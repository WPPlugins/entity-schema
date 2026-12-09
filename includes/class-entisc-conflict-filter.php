<?php
/**
 * Pure helpers for stripping duplicate schema from other SEO plugins.
 *
 * Kept WordPress-light and loadable so the filtering logic can be unit-tested
 * independently of the main plugin bootstrap. Rank Math keys its site-wide
 * node 'publisher' (an Organization, or the LocalBusiness subtype chosen in
 * Local SEO) with a companion 'place'; only Rank Math Pro's per-location
 * nodes live under their own schema-<meta_id> keys. The Rank Math filters
 * therefore remove by @type as well as by key. WebSite is never removed.
 *
 * @package Entity_Schema
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Stateless conflict-filter helpers.
 */
class Entisc_Conflict_Filter {

	/**
	 * Whether a node's @type (a string or array of strings) is one Entity Schema
	 * owns and should therefore be removed from another plugin's output.
	 *
	 * @param mixed $type  The node's @type (string or array).
	 * @param array $owned List of owned @type names.
	 * @return bool
	 */
	public static function type_is_owned( $type, $owned ) {
		$types = is_array( $type ) ? $type : array( $type );
		foreach ( $types as $t ) {
			if ( in_array( $t, $owned, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a node is typed Person (alone or with other types, such as the
	 * ["Person","Organization"] site entity Yoast and Rank Math emit when the
	 * site represents a person). Entity Schema owns the business entity, never
	 * a person, so sweeps leave these nodes and the references to them alone.
	 *
	 * @param mixed $node Graph node.
	 * @return bool
	 */
	public static function is_person_entity( $node ) {
		return is_array( $node ) && isset( $node['@type'] ) && in_array( 'Person', (array) $node['@type'], true );
	}

	/**
	 * Remove ONLY FAQPage-typed entries from a rank_math/json_ld data array.
	 *
	 * Inner-page scope: when Entity Schema has FAQ data for the current post it
	 * owns the FAQPage node and nothing else, so the other plugin's
	 * Organization/WebSite (and every reference to them) must survive intact.
	 *
	 * @param mixed $data The rank_math/json_ld data (associative array).
	 * @return mixed Filtered data (unchanged if not an array).
	 */
	public static function remove_faq_nodes( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		foreach ( $data as $key => $item ) {
			if ( is_array( $item ) && isset( $item['@type'] ) && self::type_is_owned( $item['@type'], array( 'FAQPage' ) ) ) {
				unset( $data[ $key ] );
			}
		}

		return $data;
	}

	/**
	 * The @id values of the entries removed between two states of a graph
	 * (keyed or list): every entry in $before whose key is gone from $after.
	 *
	 * @param array $before Graph before removal.
	 * @param array $after  Graph after removal.
	 * @return string[] Removed @id values.
	 */
	public static function removed_ids( $before, $after ) {
		$ids = array();
		if ( ! is_array( $before ) ) {
			return $ids;
		}
		foreach ( $before as $key => $item ) {
			if ( is_array( $item ) && ! array_key_exists( $key, (array) $after ) && ! empty( $item['@id'] ) && is_string( $item['@id'] ) ) {
				$ids[] = $item['@id'];
			}
		}
		return $ids;
	}

	/**
	 * The entries removed between two states of a graph (keyed or list), as
	 * their @id and @type, for reference repair. Entries without an @id are
	 * skipped (nothing can reference them).
	 *
	 * @param array $before Graph before removal.
	 * @param array $after  Graph after removal.
	 * @return array List of array( '@id' => string, '@type' => mixed ).
	 */
	public static function removed_nodes( $before, $after ) {
		$nodes = array();
		if ( ! is_array( $before ) ) {
			return $nodes;
		}
		foreach ( $before as $key => $item ) {
			if ( is_array( $item ) && ! array_key_exists( $key, (array) $after ) && ! empty( $item['@id'] ) && is_string( $item['@id'] ) ) {
				$nodes[] = array(
					'@id'   => $item['@id'],
					'@type' => $item['@type'] ?? '',
				);
			}
		}
		return $nodes;
	}

	/**
	 * Where a reference to a removed node should point instead, given the
	 * graph Entity Schema itself emits on the page: to the same @id when
	 * Entity Schema emits that very node (the reference simply stays), to
	 * Entity Schema's node of the same @type when it emits one, otherwise
	 * nowhere (the reference is removed). Only exact @ids and types are
	 * matched; a subtype is not treated as "the same type".
	 *
	 * @param array $removed_nodes Output of removed_nodes().
	 * @param array $own_graph     Entity Schema's own nodes on the page (list).
	 * @return array<string,string> removed @id => replacement @id.
	 */
	public static function reference_map( $removed_nodes, $own_graph ) {
		$map = array();
		if ( empty( $removed_nodes ) || empty( $own_graph ) || ! is_array( $own_graph ) ) {
			return $map;
		}
		$own_ids     = array();
		$own_by_type = array();
		foreach ( $own_graph as $node ) {
			if ( ! is_array( $node ) || empty( $node['@id'] ) || ! is_string( $node['@id'] ) ) {
				continue;
			}
			$own_ids[ $node['@id'] ] = true;
			foreach ( (array) ( $node['@type'] ?? array() ) as $type ) {
				// A Person is never "the same entity" by type (a founder is not
				// the site entity), so Person nodes are matched by @id only.
				if ( is_string( $type ) && 'Person' !== $type && ! isset( $own_by_type[ $type ] ) ) {
					$own_by_type[ $type ] = $node['@id'];
				}
			}
		}
		foreach ( $removed_nodes as $removed ) {
			$id = $removed['@id'] ?? '';
			if ( '' === $id ) {
				continue;
			}
			if ( isset( $own_ids[ $id ] ) ) {
				$map[ $id ] = $id;
				continue;
			}
			foreach ( (array) ( $removed['@type'] ?? array() ) as $type ) {
				if ( is_string( $type ) && 'Person' !== $type && isset( $own_by_type[ $type ] ) ) {
					$map[ $id ] = $own_by_type[ $type ];
					break;
				}
			}
		}
		return $map;
	}

	/**
	 * Repair every `{ "@id": X }` reference whose target node was removed
	 * from the graph, so no node is left pointing at an @id that no longer
	 * exists on the page: the reference is remapped when $replacements names
	 * a substitute (see reference_map()), otherwise dropped. Walks each
	 * surviving node's properties recursively: a bare reference object is
	 * remapped or unset, a list of references is filtered (and unset when
	 * emptied), nested objects are descended into. A node's own `@id` string
	 * is never touched. Works for keyed graphs (Rank Math) and plain lists
	 * (AIOSEO / Yoast @graph).
	 *
	 * @param mixed    $data         Graph (array of nodes, keyed or list).
	 * @param string[] $removed_ids  @id values of the nodes that were removed.
	 * @param array    $replacements Optional removed @id => replacement @id.
	 * @return mixed Repaired graph (unchanged if not an array or nothing removed).
	 */
	public static function remove_dangling_references( $data, $removed_ids, $replacements = array() ) {
		if ( ! is_array( $data ) || empty( $removed_ids ) ) {
			return $data;
		}
		$replacements = is_array( $replacements ) ? $replacements : array();
		foreach ( $data as $key => $node ) {
			if ( is_array( $node ) ) {
				$data[ $key ] = self::strip_references( $node, $removed_ids, $replacements );
			}
		}
		return $data;
	}

	/**
	 * Recursive worker for remove_dangling_references(): repairs dangling
	 * references in one node's properties.
	 *
	 * @param array    $node         Node (or nested object) to clean.
	 * @param string[] $removed_ids  @id values that no longer exist.
	 * @param array    $replacements removed @id => replacement @id.
	 * @return array Repaired node.
	 */
	private static function strip_references( $node, $removed_ids, $replacements = array() ) {
		foreach ( $node as $prop => $value ) {
			if ( '@id' === $prop || ! is_array( $value ) ) {
				continue;
			}
			if ( self::is_dangling_reference( $value, $removed_ids ) ) {
				if ( isset( $replacements[ $value['@id'] ] ) ) {
					$node[ $prop ] = array( '@id' => $replacements[ $value['@id'] ] );
				} else {
					unset( $node[ $prop ] );
				}
				continue;
			}
			// A list of references (or mixed list): repair or drop the dangling ones.
			if ( array_keys( $value ) === range( 0, count( $value ) - 1 ) ) {
				$kept = array();
				foreach ( $value as $entry ) {
					if ( is_array( $entry ) ) {
						if ( self::is_dangling_reference( $entry, $removed_ids ) ) {
							if ( isset( $replacements[ $entry['@id'] ] ) ) {
								$kept[] = array( '@id' => $replacements[ $entry['@id'] ] );
							}
							continue;
						}
						$entry = self::strip_references( $entry, $removed_ids, $replacements );
					}
					$kept[] = $entry;
				}
				if ( empty( $kept ) ) {
					unset( $node[ $prop ] );
				} else {
					$node[ $prop ] = $kept;
				}
				continue;
			}
			$node[ $prop ] = self::strip_references( $value, $removed_ids, $replacements );
		}
		return $node;
	}

	/**
	 * Whether a value is a bare `{ "@id": X }` reference to a removed node.
	 *
	 * @param array    $value       Candidate value.
	 * @param string[] $removed_ids @id values that no longer exist.
	 * @return bool
	 */
	private static function is_dangling_reference( $value, $removed_ids ) {
		return isset( $value['@id'] ) && 1 === count( $value ) && is_string( $value['@id'] )
			&& in_array( $value['@id'], $removed_ids, true );
	}

	/**
	 * Location-page filter for Rank Math's `rank_math/json_ld` data: remove
	 * the business-location nodes only. Rank Math Pro keeps a location post's
	 * node under its `schema-<meta_id>` key (any schema a user attached to the
	 * post lives under such a key, so removal is strictly by @type) and adds
	 * the companion `place` node. Organization (`publisher`), WebSite, WebPage
	 * and BreadcrumbList are kept, as on every inner page.
	 *
	 * @param mixed $data           The rank_math/json_ld data (associative array).
	 * @param array $location_types Business-location @types to remove
	 *                              (LocalBusiness, its subtypes, Place).
	 * @return mixed Filtered data (unchanged if not an array).
	 */
	public static function filter_rank_math_location( $data, $location_types ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$before = $data;

		foreach ( $data as $key => $item ) {
			if ( ! is_array( $item ) || self::is_person_entity( $item ) ) {
				continue;
			}
			$is_place_key = 'place' === $key && ! isset( $item['@type'] );
			if ( $is_place_key || ( isset( $item['@type'] ) && self::type_is_owned( $item['@type'], $location_types ) ) ) {
				unset( $data[ $key ] );
			}
		}

		return self::remove_dangling_references( $data, self::removed_ids( $before, $data ) );
	}

	/**
	 * Front-page filter for Rank Math's `rank_math/json_ld` data: remove the
	 * site-wide node under 'publisher' (Organization, or the LocalBusiness
	 * subtype chosen in Local SEO) and ANY other entity Entity Schema owns by
	 * type (the companion 'place', a location post's schema-<meta_id> node),
	 * then repair references orphaned by those removals. The WebSite stays
	 * (site-name signal, not a business entity); its publisher is pointed at
	 * Entity Schema's Organization by the repair.
	 *
	 * @param mixed $data        The rank_math/json_ld data (associative array).
	 * @param array $owned_types @types Entity Schema owns (base + business types).
	 * @param array $own_graph   Entity Schema's own nodes on this page, used to
	 *                           repair references to removed nodes (see
	 *                           reference_map()); empty = drop such references.
	 * @return mixed Filtered data (unchanged if not an array).
	 */
	public static function filter_rank_math( $data, $owned_types, $own_graph = array() ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		$before = $data;

		// Rank Math's known key for the site-wide Organization / LocalBusiness.
		// In Person mode the publisher is the person (typed Person or
		// ["Person","Organization"]): it is not the business, so it stays.
		if ( isset( $data['publisher'] ) && ! self::is_person_entity( $data['publisher'] ) ) {
			unset( $data['publisher'] );
		}

		// Remove any remaining entity whose @type Entity Schema owns (covers the
		// Local SEO LocalBusiness entity wherever Rank Math keys it). Person-typed
		// nodes are never Entity Schema's.
		foreach ( $data as $key => $item ) {
			if ( is_array( $item ) && isset( $item['@type'] ) && ! self::is_person_entity( $item ) && self::type_is_owned( $item['@type'], $owned_types ) ) {
				unset( $data[ $key ] );
			}
		}

		// Repair references that now point at removed nodes (Organization,
		// WebSite, the Local SEO entity and its #place): a surviving node's
		// publisher/isPartOf/about/... ref is pointed at Entity Schema's node
		// of the same @id or type when it emits one here, otherwise dropped.
		$removed = self::removed_nodes( $before, $data );
		return self::remove_dangling_references( $data, array_column( $removed, '@id' ), self::reference_map( $removed, $own_graph ) );
	}

	/**
	 * The @id values a graph (or a list of graphs) defines: every node, at any
	 * depth, that carries an @id and at least one other property. Bare
	 * `{ "@id": X }` objects are references, not definitions.
	 *
	 * @param mixed $data Graph data (node, @graph wrapper, keyed or list).
	 * @return string[] Defined @ids, in document order, deduplicated.
	 */
	public static function defined_ids( $data ) {
		$ids = array();
		self::collect_ids( $data, $ids, false );
		return $ids;
	}

	/**
	 * The @id values a graph (or a list of graphs) references: every bare
	 * `{ "@id": X }` object at any depth.
	 *
	 * @param mixed $data Graph data (node, @graph wrapper, keyed or list).
	 * @return string[] Referenced @ids, in document order, deduplicated.
	 */
	public static function referenced_ids( $data ) {
		$ids = array();
		self::collect_ids( $data, $ids, true );
		return $ids;
	}

	/**
	 * Walk graph data collecting defined or referenced @ids.
	 *
	 * @param mixed    $data       Graph data.
	 * @param string[] $ids        Accumulator (by reference).
	 * @param bool     $references True to collect references, false for definitions.
	 */
	private static function collect_ids( $data, &$ids, $references ) {
		if ( ! is_array( $data ) ) {
			return;
		}
		if ( isset( $data['@id'] ) && is_string( $data['@id'] ) ) {
			$is_reference = 1 === count( $data );
			if ( $is_reference === $references && ! in_array( $data['@id'], $ids, true ) ) {
				$ids[] = $data['@id'];
			}
		}
		foreach ( $data as $value ) {
			if ( is_array( $value ) ) {
				self::collect_ids( $value, $ids, $references );
			}
		}
	}

	/**
	 * Observer for another plugin's schema output: record the @ids it defines
	 * and hand the data back untouched. Used on inner pages to learn whether
	 * an SEO plugin already emits a node Entity Schema references.
	 *
	 * @param mixed    $data Filter value (graph data).
	 * @param string[] $seen Accumulator of defined @ids (by reference).
	 * @return mixed $data, unchanged.
	 */
	public static function observe_ids( $data, &$seen ) {
		foreach ( self::defined_ids( $data ) as $id ) {
			if ( ! in_array( $id, $seen, true ) ) {
				$seen[] = $id;
			}
		}
		return $data;
	}

	/**
	 * Identity properties kept when a homepage node is repeated, compactly, on
	 * an inner page so references to it resolve.
	 *
	 * @var string[]
	 */
	const COMPACT_KEYS = array( '@type', '@id', 'name', 'alternateName', 'legalName', 'url', 'logo', 'image', 'sameAs' );

	/**
	 * A compact copy of a node: its identity properties only (COMPACT_KEYS, in
	 * the node's own key order), minus any value that references another node,
	 * so the copy can never introduce a dangling reference of its own.
	 *
	 * @param array $node Full node (e.g. the homepage Organization).
	 * @return array Compact node.
	 */
	public static function compact_node( $node ) {
		$compact = array();
		foreach ( (array) $node as $key => $value ) {
			if ( ! in_array( $key, self::COMPACT_KEYS, true ) ) {
				continue;
			}
			if ( is_array( $value ) && array() !== self::referenced_ids( $value ) ) {
				continue;
			}
			$compact[ $key ] = $value;
		}
		return $compact;
	}

	/**
	 * Compact nodes Entity Schema must add so its own references resolve on
	 * the page: for each @id its printed graphs reference but nothing on the
	 * page defines (neither those graphs nor the SEO plugin's output), the
	 * compact form of the node with that @id in the homepage graph. Person
	 * nodes are never copied, and nothing is invented when the homepage graph
	 * lacks the @id.
	 *
	 * @param array    $own_graphs   Graphs Entity Schema prints on the page.
	 * @param string[] $emitted_ids  @ids other plugins define on the page.
	 * @param array    $source_graph The homepage graph (node or @graph wrapper).
	 * @return array List of compact nodes.
	 */
	public static function missing_reference_nodes( $own_graphs, $emitted_ids, $source_graph ) {
		$defined = array_merge( self::defined_ids( $own_graphs ), (array) $emitted_ids );
		$missing = array_diff( self::referenced_ids( $own_graphs ), $defined );
		if ( empty( $missing ) || ! is_array( $source_graph ) ) {
			return array();
		}

		$sources = isset( $source_graph['@graph'] ) && is_array( $source_graph['@graph'] ) ? $source_graph['@graph'] : array( $source_graph );
		$nodes   = array();
		foreach ( $sources as $node ) {
			if ( is_array( $node ) && isset( $node['@id'] ) && in_array( $node['@id'], $missing, true ) && ! self::is_person_entity( $node ) ) {
				$nodes[] = self::compact_node( $node );
			}
		}
		return $nodes;
	}

	/**
	 * Repair another plugin's references to nodes Entity Schema stopped it
	 * from building at all. On the front page the Yoast and AIOSEO sweeps
	 * suppress the plugin's Organization before its graph is assembled, so
	 * the graph-level repair never sees it removed, while the plugin's
	 * WebSite/WebPage still reference it (publisher, about). That resolves
	 * only when Entity Schema's entity shares the @id (#organization); for an
	 * entity such as Casino's #casino it would dangle. Each suppressed @id
	 * that neither this graph nor Entity Schema's defines is repointed at
	 * Entity Schema's entity when it renders here, otherwise dropped.
	 *
	 * @param mixed    $data           The plugin's final graph (list or @graph wrapper).
	 * @param string[] $suppressed_ids @ids of nodes the sweep kept the plugin from building.
	 * @param array    $own_graph      Entity Schema's own nodes on the page.
	 * @param string   $entity_id      Entity Schema's business entity @id.
	 * @return mixed Repaired graph (unchanged if nothing is unresolved).
	 */
	public static function repair_suppressed_references( $data, $suppressed_ids, $own_graph, $entity_id ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$own_ids = self::defined_ids( $own_graph );
		$missing = array_values( array_diff( (array) $suppressed_ids, self::defined_ids( $data ), $own_ids ) );
		if ( empty( $missing ) ) {
			return $data;
		}
		$map = array();
		if ( is_string( $entity_id ) && in_array( $entity_id, $own_ids, true ) ) {
			$map = array_fill_keys( $missing, $entity_id );
		}
		return self::remove_dangling_references( $data, $missing, $map );
	}

	/**
	 * The candidate @ids (Entity Schema's business entity) that cannot resolve
	 * on the page: no other plugin emits them and the homepage graph, the only
	 * source Entity Schema prints or copies the business node from, lacks
	 * them (e.g. a blank business name renders no homepage graph).
	 *
	 * @param string[] $candidate_ids Business entity @ids Entity Schema references.
	 * @param string[] $emitted_ids   @ids other plugins define on the page.
	 * @param mixed    $source_graph  The homepage graph (node, @graph wrapper or empty).
	 * @return string[] @ids whose references must be omitted.
	 */
	public static function unresolvable_ids( $candidate_ids, $emitted_ids, $source_graph ) {
		$resolvable = array_merge( (array) $emitted_ids, self::defined_ids( $source_graph ) );
		return array_values( array_diff( array_filter( (array) $candidate_ids, 'is_string' ), $resolvable ) );
	}

	/**
	 * Remove every reference to the given @ids from graph data Entity Schema is
	 * about to print (a bare `{ "@id": X }` value is unset; a list keeps its
	 * other entries). Accepts a single node, a list of nodes or an @graph
	 * wrapper; anything else, or an empty @id list, passes through unchanged.
	 *
	 * @param mixed    $data Graph data.
	 * @param string[] $ids  @ids whose references to omit.
	 * @return mixed Data without those references.
	 */
	public static function omit_references( $data, $ids ) {
		if ( ! is_array( $data ) || empty( $ids ) ) {
			return $data;
		}
		$is_list = array() !== $data && array_keys( $data ) === range( 0, count( $data ) - 1 );
		if ( $is_list || isset( $data['@graph'] ) ) {
			return self::remove_dangling_references( $data, $ids );
		}
		$wrapped = self::remove_dangling_references( array( $data ), $ids );
		return $wrapped[0];
	}
}

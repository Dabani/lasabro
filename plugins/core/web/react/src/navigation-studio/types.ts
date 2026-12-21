/** The shapes the Studio works with. The API ones are the bodies of section 7; the edited ones add what the editor needs. */

export interface InheritedState { parent_id: string | null; sort_order: number; icon: string | null; hidden: boolean }
export interface OverriddenState { hidden: boolean; parent: boolean; sort: boolean; icon: boolean; labels: boolean }

/** A node of `GET /navigation/profiles/{id}/tree`. */
export interface StudioApiNode {
  id: string; code: string; label_key: string | null; label: string | null; labels: Record<string, string> | null;
  icon: string | null; route: string | null; external_url: string | null; open_in_new_tab: boolean; description_key: string | null;
  is_custom: boolean; plugin_id: string | null; permission: string | null; hidden: boolean; empty: boolean;
  inherited: InheritedState; overridden: OverriddenState; children: StudioApiNode[];
}

/**
 * A node as the editor holds it. `sort` is the node's effective position number; `labels` is never null.
 * The server sends only the inherited sort, so the number is derived when the tree is loaded (see `fromApi`).
 */
export interface StudioNode extends Omit<StudioApiNode, 'children' | 'labels'> {
  labels: Record<string, string>;
  sort: number;
  children: StudioNode[];
}
export type Tree = StudioNode[];

/** One entry of `PUT /navigation/profiles/{id}/items`. `hidden` is always sent: left out it would mean "visible". */
export interface OverrideRow {
  item_id: string; hidden: boolean; parent_id?: string | null; sort_order?: number; icon?: string; labels?: Record<string, string>;
}

export interface ProfileInfo { id: string; code: string; name: string | null; description: string | null; base_profile_id: string | null; version: number }
export interface ProfileRow extends ProfileInfo { name: string; is_default: boolean; role_ids: string[]; override_count: number }
export interface TreeResponse { data: StudioApiNode[]; profile: ProfileInfo }
export interface PreviewNode {
  id: string; code: string; label: string | null; label_key: string | null; labels: Record<string, string> | null; icon: string | null;
  route: string | null; external_url: string | null; is_custom: boolean; children: PreviewNode[];
}

export const SYSTEM_PROFILE = 'system';
/** The languages the Studio edits labels for. */
export const LABEL_LANGUAGES = ['en', 'fr', 'rw', 'sw'] as const;
export const LABEL_MAX = 80;
export const MAX_PROFILES = 20;
export const MAX_CUSTOM_ITEMS = 200;

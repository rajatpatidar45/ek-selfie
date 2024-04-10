
export interface Media {
    id?: number | null,
    combination_name?: string | null,
    asset_type?: string | null,
    asset_path?: string | null,
    asset_ios?: string | null,
    asset_mime?: string | null,
    capture_second?: string | null,
    hand_type?: string | null,
    team_id?: string | null,
    players_ids?: Array<number> | null
}
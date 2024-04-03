export interface Filter {
    id: number | null,
    name: string | null,
    thumbnail: string | null,
    fullimage: string | null,
    assets: Array<Asset> | null
}
export interface Filter {
  id?: number | null,
  name?: string | null,
  thumbnail?: string | null,
  background_thumbnail?: string | null,
  deepar_file?: string | null,
}

export interface FilterServiceInterface {
  getFilters(): Promise<Array<Filter>>
}
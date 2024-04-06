import { Artist } from '../models/Artist'

export interface ArtistService {
  getArtists(query: string): Promise<Array<Artist>>
}

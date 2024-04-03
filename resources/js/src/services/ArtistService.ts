import { Artist } from '../models/Artist'

export interface ArtistService {
  getArtists(): Promise<Array<Artist>>
}

/*
{
			"id": 2,
			"name": "Camille",
			"thumbnail": "Assets/artists/Stromae.png",
			"fullimage": "Assets/artists/Stromae.png",
			"assets": [
				{
					"id": 2,
					"thumbnail": "Assets/artists/Camille.png",
					"fullimage": "Assets/artists/Camille.png"
				}
			]
		}
 */


export interface Asset {
  id: number | null,
  thumbnail: string | null,
  fullimage: string | null,
  facingmode?: string | null,
  locale?:string|null
}

export interface Video {
  id: number | null,
  name: string | null,
  position: number | string | null,
  url: string | null,
  artist_id?: number | null
}

export interface Artist {
  id: number | null,
  name: string | null,
  thumbnail: string | null,
  tshirt_thumbnail: string | null,
  background_thumbnail: string | null,
  fullimage: string | null,
  assets: Array<Asset> | null,
  videos?: Array<Video> | null,
  selected_count?: number | null,
  selected_count_1?: number | null,
  selected_count_2?: number | null,
  selected_count_3?: number | null,
  selected_count_4?: number | null
}

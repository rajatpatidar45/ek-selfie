import { Team } from '../models/Team'

export interface TeamService {
  getTeams(): Promise<Array<Team>>
}

import { Register } from '../models/Register'

export interface UserService {
  register(user: Register): Promise<Register>
}

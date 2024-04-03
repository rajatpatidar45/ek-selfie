import { UPLOAD_IMAGE } from './ActionTypes';
const initialState = {
    endpoint: ''
}
const reducer = (state = initialState, action) => {
    switch (action.type) {
        case UPLOAD_IMAGE:
            return {
                ...state,
                endpoint: action.payload
            };
        default:
            return state;
    }
}
export default reducer;

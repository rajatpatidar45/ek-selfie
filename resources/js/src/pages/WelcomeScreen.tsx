import React from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'

export default function WelcomeScreen() {
  const navigate = useNavigate()
  return (
    <div className="WelcomeScreen main-wrapper">
       <div className='btn_one welcome-button-div'>
          <button type='button' className='btn_submit form_submit welcome-start' onClick={()=>{
              navigate(PageRoutes.Language.replace(':locale','select'));
          }}>
                Start                   
           </button>
        </div>
    </div>
  )
}

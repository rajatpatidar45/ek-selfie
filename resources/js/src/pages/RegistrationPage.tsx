import React, { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { toast } from 'react-toastify'
import { type TranslationState } from '../HOC/withAppSettings'
import { type ArtistModel, withArtists } from '../HOC/withArtists'
import { Spinner } from '../components/common/Spinner'

import { PageRoutes } from '../models/RootEnum'
import { type ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next'

type ErrorContainer = {
  [key: string]: string | undefined | null
}
const RegistrationPage = ({
  getSelectedArtist,
  register,
  app_registration_required,
}: ArtistModel & { artistState?: ArtistState } & TranslationState) => {
  const navigate = useNavigate()
  const [isRegistering, setIsRegistring] = useState<boolean>(false)
  const [user, setUser] = useState({
    name: '',
    first_name: '',
    email: '',
    opt_in : false
  })
  const [errors, setErrors] = useState<ErrorContainer>({
    name: '',
    first_name: '',
    email: '',
    opt_in : ''
  })
  const { t, i18n } = useTranslation();

  useEffect(() => {

    const registration_data = localStorage.getItem("registration_data");
    if(registration_data){
      const registration_data_parsed = JSON.parse(registration_data);
      if(registration_data_parsed && (new Date().getTime() < registration_data_parsed?.expire_at)){
        navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage))
      }
    }

    if (app_registration_required == '0') {
      navigate(PageRoutes.Root.replace(':locale', i18n.resolvedLanguage))
    } else if (getSelectedArtist) {
      const artist = getSelectedArtist()
      if (!artist?.id) {
        navigate(PageRoutes.Root.replace(':locale', i18n.resolvedLanguage))
      }
    }
  }, [app_registration_required, navigate, getSelectedArtist])

  function submitHandler(event: React.FormEvent<HTMLFormElement>): void {

    event.preventDefault()
    
    if (register) {

      let map: ErrorContainer = {}

      if (user.name.length === 0) {
        map.name = t('registration.errors_invalid_name')
      }

      if (user.first_name.length === 0) {
        map.first_name = t('registration.errors_invalid_first_name');
      }

      if (user.email.length === 0) {
        map.email = t('registration.errors_invalid_email');
      }

      if (Object.keys(map).length > 0) {
        setErrors(map)
      } else {
        setIsRegistring(true)
        register(user)
          .then((_usr) => {
            setIsRegistring(false)
            localStorage.setItem('user_id', _usr.data.user_id)
            let expire_at = new Date().getTime()+(2*24*60*60*1000);  // 48 Hours
            _usr.data.expire_at = expire_at;
            localStorage.setItem('registration_data', JSON.stringify(_usr.data))
            localStorage.setItem('user_id', _usr.data.user_id)
            navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage))
          })
          .catch((error) => {
            setIsRegistring(false)
            console.log(error);
            toast(error?.response?.data?.message ?? 'Something went wrong please try again')
          })
      }
    }
  }

  const handleChange = (event: React.ChangeEvent<HTMLInputElement>) => {
    // console.info(event.target?.name)
    const { name, value } = event.target
    setUser((register) => ({
      ...register,
      [name]: value,
    }))
  }

  const handleChangeCheckbox = (event: React.ChangeEvent<HTMLInputElement>) => {
    // console.info(event.target?.name)
    const { name, checked } = event.target
    setUser((register) => ({
      ...register,
      [name]: checked,
    }))
  }

  const style: React.CSSProperties = {
    overflow: 'hidden',
  }
  return (
    <>
      <div className='meet_team_wrapper main-wrapper padding_36' style={style}>
        <div className='header_logo d-block'>
          <div className='team_logo register_header'>
            <div>
              <Link to={PageRoutes.Root.replace(':locale', i18n.resolvedLanguage)} className='back-div'>
                <img
                  src='/images/left-arrow.svg'
                  alt=''
                  onClick={() => {
                    navigate(PageRoutes.Artists.replace(':locale', i18n.resolvedLanguage))
                  }}
                />
              </Link>
            </div>
            {/* <div>
              <img src={appSettinsState?.appSettings?.second_logo} alt='' className='img-fluid' />
            </div> */}
          </div>
        </div>
        <div className='team_box'>
          <div className='team_inner register_form'>
            <h1 className='team_title title-background'>{t('registration.title')}</h1>
            <div className='form-box'>
              <form onSubmit={submitHandler}>
                <div className='form-group'>
                  {/* <label htmlFor='formGroupNameInput'>
                  {t('registration.fields_name_label')}

                  </label> */}
                  <input
                    type='text'
                    name='name'
                    value={user.name}
                    className={`form-control ${errors?.name ? 'is-invalid' : ''} inputs`}
                    id='formGroupNameInput'
                    placeholder= {t('registration.fields_name_placeholder')}
                    onChange={(e) => handleChange(e)}
                  />
                  {errors?.name && <div className='invalid-feedback'> {errors?.name} </div>}
                </div>
                <div className='form-group'>
                  {/* <label htmlFor='formGroupEmailInput'>
                    { t('registration.fields_email_label')}
                  </label> */}
                  <input
                    type='text'
                    name='first_name'
                    value={user.first_name}
                    className={`form-control ${errors?.first_name ? 'is-invalid' : ''} inputs`}
                    id='formGroupEmailInput'
                    placeholder={t('registration.fields_first_name_placeholder')}
                    onChange={(e) => handleChange(e)}
                  />
                  {errors?.first_name && <div className='invalid-feedback'> {errors?.first_name} </div>}
                </div>
                <div className='form-group'>
                  {/* <label htmlFor='formGroupTelInput'>
                  { t('registration.fields_phone_label')}

                  </label> */}
                  <input
                    type='email'
                    name='email'
                    value={user.email}
                    className={`form-control ${errors?.email ? 'is-invalid' : ''} inputs`}
                    id='formGroupTelInput'
                    placeholder={t('registration.fields_email_placeholder')}
                    onChange={(e) => handleChange(e)}
                  />
                  {errors?.email && <div className='invalid-feedback'> {errors?.email} </div>}
                </div>
                <div className='check-box-group'>
                <label className={`${errors?.opt_in ? 'is-invalid' : ''}`}>
                  <input value={user.opt_in} type="checkbox" name="opt_in" onChange={(e) => handleChangeCheckbox(e)}/>
                  <span>{t('registration.fields_check_box_label')}</span>
                </label>
                  {errors?.opt_in && <div className='invalid-feedback'> {errors?.opt_in} </div>}
                </div>

                <div className='d-flex justify-content-center'>
                  <button disabled={isRegistering} type='submit' className='btn btn_submit form_submit border-br'>

                    { t('registration.submit_button')}
                    <Spinner animating={isRegistering} />
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}
export default withArtists(RegistrationPage)

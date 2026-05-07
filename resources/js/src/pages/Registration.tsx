import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { type ArtistModel } from '../HOC/withArtists'

import { FunFactors, PageRoutes } from '../models/RootEnum'
import { useTranslation } from 'react-i18next'
import { FieldState } from '../redux/slices/FieldSlice'
import Fields from '../components/field/Fields'
import { Locals } from '../helpers/Storage'
import { withFields } from '../HOC/withFields'
import { Loader } from '../components/common/Loader'
import { IS_KIOSK_MODE } from '../helpers/constants'
import BackArrow from '../components/common/BackArrow'
import SEOTitle from '../components/SEOTitle'

const Registration = ({
    fieldState,
    app_registration_required,
    kiosk_registration_required
}: {fieldState: FieldState} & ArtistModel ) => {
    const navigate = useNavigate()
    const [isLoading, setLoading] = useState(false)
    const { t } = useTranslation();

    useEffect(() => {
		setLoading(fieldState?.loading ?? false)
	}, [fieldState])

    const Loading = <Loader text={t('registration.loading')} />

    const handleSubmitForm = (replace = false) => {
        const funfactor = localStorage.getItem(Locals.FUN_FACTOR);

        if(funfactor === FunFactors.FILTER){
            navigate(PageRoutes.FILTERS, { replace });
        }else{
            navigate(PageRoutes.CameraType, { replace });
        }
    }
    const isKioskMode = IS_KIOSK_MODE;
    // console.log("Is kiosk mode?", isKioskMode); // true for kiosk subdomain
    // console.log({kiosk_registration_required})

    useEffect(() => {
        if(isKioskMode){
            if(kiosk_registration_required == '0'){
                // console.log("Kiosk registration not required, redirecting...");
                handleSubmitForm(true)
            } else {
                // console.log("Kiosk registration required, staying on registration page.");
                const registration_data = localStorage.getItem(Locals.REGISTRATION_DATA);
                const registration_data_expire_at = localStorage.getItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
                if (registration_data) {
                    const registration_data_parsed = JSON.parse(registration_data);
                    if (registration_data_parsed && registration_data_expire_at && (new Date().getTime() < Number(registration_data_expire_at))) {
                        handleSubmitForm(true)
                    }
                }
            }
        }else {
            if (app_registration_required == '0') {
            // if (app_registration_required == '0' || isKioskMode) {
                // console.log("Registration not required, redirecting...");
                handleSubmitForm(true)
            }else{
                // console.log("Registration required, staying on registration page.");
                const registration_data = localStorage.getItem(Locals.REGISTRATION_DATA);
                const registration_data_expire_at = localStorage.getItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
                if (registration_data) {
                    const registration_data_parsed = JSON.parse(registration_data);
                    if (registration_data_parsed && registration_data_expire_at && (new Date().getTime() < Number(registration_data_expire_at))) {
                        handleSubmitForm(true)
                    }
                }
            }
        }
    }, [app_registration_required, navigate])

    // if (isKioskMode) {
    //     return null;
    // }

    return (
        <section className="proximus-form-section">
            <SEOTitle title="Registration" />
            {isKioskMode && (
                <div className="arrow">
                    <BackArrow onClick={() => navigate(PageRoutes.TEAM)} />
                </div>
            )}
            <div className="container">
                <div className="form-main-div">
                    <div className="heading-div text-center">
                        <h3 className="heading head-color">{t('registration.title')}</h3>
                        {/* <div className="form-content-div">
                            <p className="content">
                                {t('registration.description')}
                            </p>
                        </div> */}
                    </div>
                    <div className="form-section">
                        {fieldState?.fields?.length === 0 ? Loading :
                            <Fields fields={fieldState.fields ?? []}
                                handleSubmitForm={handleSubmitForm}
                            />
                        }
                    </div>
                </div>
            </div>
        </section>
    )
}
export default withFields(Registration)

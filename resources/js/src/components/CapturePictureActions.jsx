import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import { toast } from 'react-toastify'
import { useTranslation } from 'react-i18next'
import { Spinner } from './common/Spinner'
import { Locals } from '../helpers/Storage'
import { CloudinaryClient, GuestcamApi } from '../Apis/PROXClient'
import {CLOUDINARY_OVERRLAY_PATH} from "../Apis/ApiConstants";
import { useDispatch } from 'react-redux'
import { getSendImageDataMethod } from '../redux/action/Action'

const CapturePictureActions = ({ capturedUrl = "", handleRefresh = () => {}, handleSharePhoto = () => {}}) => {

    const navigate = useNavigate()
    const { t } = useTranslation();
    const dispatch = useDispatch();
    const [isUploading, setUploading] = useState(false)

    const handleUploadPhoto = async () => {
		if(!capturedUrl.length){
			return;
		}

        setUploading(true);

        try{
            const data = await fetch(capturedUrl ?? '')
            const blob = await data.blob()

            const typeArray = blob.type.split("/");
            const filename = "captured." + (typeArray[1] ?? 'png')
            const newFile = new File([blob], filename,{ type: blob.type })
            const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA));
            // console.info({ data: localStorage.getItem(Locals.REGISTRATION_DATA)})
            // console.info(registration_data)
            const event_id = registration_data.event_id ?? "";
            const mail_recipient_id = registration_data.id ?? "";

            const formdata = new FormData()
            formdata.append('file', newFile)
            formdata.append('mail_recipient_id', mail_recipient_id ?? "")
            formdata.append('event_id', event_id ?? "")
            dispatch(getSendImageDataMethod(formdata)).then((_response) => {
                setUploading(false);
                const mediaObjectPayload = _response?.data;
                console.log(mediaObjectPayload);
                navigate(PageRoutes.ThankYou, {replace : true, state: { mediaObjectPayload }});
            })
            .catch((error) => {
                console.error(error)
                setUploading(false);
                toast(t('preview.uploading') + " " + (_.first(error?.response?.data?.data?.image) ?? 'Something went wrong please try again'))
            })
        }catch(e){
            console.error(e)
            setUploading(false);
            toast('Something went wrong please try again')
        }
	}

    return (
        <div className="photo-tool-section">
            <h3 className={`title ${!capturedUrl.length ? 'text-muted' : ''} `}>{t('general.satisfied')}</h3>

            <div className="photo-tool-btn-wrapper">
                <button type="button" disabled={!capturedUrl.length || isUploading} className="btn main-btn upload-btn secondary-btn" onClick={handleUploadPhoto}>
                    {isUploading ? <Spinner animating color={`#515151`} /> : t('general.yes')}
                </button>

                <button type="button" disabled={!capturedUrl.length || isUploading} className="btn main-btn upload-btn primary-btn" onClick={handleRefresh}>
                    {t('general.no_retry')}
                </button>
                {/**<span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleDownloadPhoto}>
                    {isDownloading ? <Spinner animating color={`#515151`} /> : <DownloadIcon />}
                    <div className="tool-name">
                        <p className="to-name">sla op</p>
                    </div>
                </span>

                <span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleRefresh}>
                    <RefreshIcon />
                    <div className="tool-name">
                        <p className="to-name">herneem</p>
                    </div>
                </span>*/}
            </div>
        </div>
    )
}

export default CapturePictureActions

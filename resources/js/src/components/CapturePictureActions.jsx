import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import { toast } from 'react-toastify'
import { useTranslation } from 'react-i18next'
import { Spinner } from './common/Spinner'
import { Locals } from '../helpers/Storage'
import { CloudinaryClient, GuestcamApi } from '../Apis/PROXClient'
import {CLOUDINARY_OVERRLAY_PATH} from "../Apis/ApiConstants";

const CapturePictureActions = ({ capturedUrl = "", handleRefresh = () => {}, handleSharePhoto = () => {}}) => {

    const navigate = useNavigate()
    const { t } = useTranslation();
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
            console.info({ data: localStorage.getItem(Locals.REGISTRATION_DATA)})
            const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA));
            console.info(registration_data)
            const event_id = registration_data.event_id ?? "";
            const mail_recipient_id = registration_data.id ?? "";

            GuestcamApi.getNameAndFolderForNewMedia().then((res) => {
                const folder = res.data.folder
                const name = res.data.name


                const metadata = "mail_recipient_id="+mail_recipient_id + "|event_id="+event_id
                CloudinaryClient.uploadfile(newFile, folder, {public_id: name}, metadata)
                .then((res) => {
                    console.info({ res })
                    let mediaObjectPayload = {...res, mail_recipient_id, name, test_url:  CLOUDINARY_OVERRLAY_PATH+name}
                    if (res.resource_type === 'video'){
                        mediaObjectPayload['secure_url'] = CLOUDINARY_OVERRLAY_PATH + res.public_id;
                    }
                    // console.info({ mediaObjectPayload })
                    // console.log("media url: " + mediaObjectPayload?.url)

                    GuestcamApi.storeMediaObjectData(mediaObjectPayload).then((mediaObjectRes) => {
                        setUploading(false);
                        navigate(PageRoutes.ThankYou, {replace : true, state: { mediaObjectPayload}});
                    }).catch((e) => {
                        console.error(e)
                        setUploading(false);
                        toast('Something went wrong please try again')
                    });
                }).catch((e) => {
                    console.error(e)
                    setUploading(false);
                    toast('Something went wrong please try again')
                })
            }).catch((e) => {
                console.error(e)
                setUploading(false);
                toast('Something went wrong please try again')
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

import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import { toast } from 'react-toastify'
import { useTranslation } from 'react-i18next'
import { Spinner } from './common/Spinner'
import RefreshIcon from './icons/RefreshIcon'
import ShareIcon from './icons/ShareIcon'
import DownloadIcon from './icons/DownloadIcon'
import { getSendImageDataMethod } from '../redux/action/Action'
import { useAppDispatch } from '../redux/store'
import { Locals } from '../helpers/Storage'

const CapturePictureActions = ({ capturedUrl = "", handleRefresh = () => {}, handleSharePhoto = () => {}}) => {

    const navigate = useNavigate()
    const { i18n } = useTranslation();
    const dispatch = useAppDispatch();
    const [isDownloading, setDownloading] = useState(false)

    const handleDownloadPhoto = async () => {
		if(!capturedUrl.length){
			return;
		}

        const anchorElement = document.createElement('a')
        anchorElement.href = capturedUrl
        anchorElement.download = new Date().getTime();

        document.body.appendChild(anchorElement)
        anchorElement.click()

        document.body.removeChild(anchorElement)

        navigate(PageRoutes.ThankYou);
        return;

        setDownloading(true);

        try{
            const data = await fetch(capturedUrl ?? '')
            const blob = await data.blob()
            const formdata = new FormData()
            const newFile = new File([blob], "captured.jpg")
            const registration_data = localStorage.getItem(Locals.REGISTRATION_DATA);
            formdata.append('file', newFile)
            formdata.append('locale', i18n.language)
            if(registration_data){
                const parsed = JSON.parse(registration_data);
                if(parsed){
                    Object.keys(parsed).forEach(function(key) {
                        formdata.append(`fields[${key}]`, parsed[key])
                    })
                }
            }

            dispatch(getSendImageDataMethod(formdata))
            .then((_response) => {

                const anchorElement = document.createElement('a')
                anchorElement.href = _response.content_url
                anchorElement.download = _response.name.replace('/','-');

                document.body.appendChild(anchorElement)
                anchorElement.click()

                document.body.removeChild(anchorElement)

                navigate(PageRoutes.ThankYou);
                
                setDownloading(false);
            })
        }catch(e){
            console.error(e)
            setDownloading(false);
            toast('Something went wrong please try again')
        }
	}

    return (
        <div className="photo-tool-section">
            <span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleDownloadPhoto}>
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
            </span>
            <span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleSharePhoto}>
                <ShareIcon />
                <div className="tool-name">
                    <p className="to-name">Deel</p>
                </div>
            </span>
        </div>
    )
}

export default CapturePictureActions
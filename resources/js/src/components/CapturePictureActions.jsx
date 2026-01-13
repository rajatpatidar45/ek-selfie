import React, { useState,useEffect  } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import { toast } from 'react-toastify'
import { useTranslation } from 'react-i18next'
import { Spinner } from './common/Spinner'
import { useDispatch } from 'react-redux'
import { StatsApi } from '../Apis/PROXClient';
import TagManager from 'react-gtm-module';
const CapturePictureActions = ({ capturedUrl = "", handleRefresh = () => {},  handleSharePhoto = () => {}, imageName="", sendImage=null, userVideoBlob=null }) => {

    const navigate = useNavigate()
    const { t } = useTranslation();
    const dispatch = useDispatch();
    const [isUploading, setUploading] = useState(false)

    useEffect(() => {
        // This will clear the items when the component unmounts
        return () => {
            localStorage.removeItem('sharePageUrl');
            localStorage.removeItem('mediaUrl');
            localStorage.removeItem('effectRanOnce');
            localStorage.removeItem('uploadingIssue');
        };
    }, []); 
      
    const handleUploadPhoto = async () => {
		if(!capturedUrl.length){
			return;
		}
        let payload = {
            filter_mode: localStorage.getItem('filter_mode') ?? '',
            camera_type: localStorage.getItem('CameraType') ?? null,
            hand_type: localStorage.getItem('HandType') ?? null,
            team_id: localStorage.getItem('teamId') ?? null,
            team_name: localStorage.getItem('teamName') ?? null,
            background_id: (() => {
                const bg = localStorage.getItem('backgroundImage');
                if (bg) {
                    try {
                        return JSON.parse(bg).id ?? null;
                    } catch {
                        return null;
                    }
                }
                return null;
            })(),
            media_name: (() => {
                const media = localStorage.getItem('SelectedMedia');
                if (media) {
                    try {
                        return JSON.parse(media).name ?? null;
                    } catch {
                        return null;
                    }
                }
                return null;
            })(),
            media_id: (() => {
                const media = localStorage.getItem('SelectedMedia');
                if (media) {
                    try {
                        return JSON.parse(media).id ?? null;
                    } catch {
                        return null;
                    }
                }
                return null;
            })(),
            filter_name: (() => {
                const filter = localStorage.getItem('selectedFilter');
                if (filter) {
                    try {
                        return JSON.parse(filter).name ?? null;
                    } catch {
                        return null;
                    }
                }
                return null;
            })(),
            ai_background: localStorage.getItem('ai_background') ?? null,
            standard_background: localStorage.getItem('standard_background') ?? null,
        };
        StatsApi.sendStats(payload)
            .then((res) => {
                TagManager.dataLayer({
                    dataLayer: {
                        event: 'total_images_captured',
                        label: 'Image Captured Success Event.',
                    }
                });
                console.log(res);
            })
            .catch((err) => {
                console.error(err);
            });
        // const data = await fetch(capturedUrl ?? '')
        // const blob = await data.blob()
        
        // navigate(PageRoutes.ThankYou, {replace : true, state: { blob }});
        navigate(PageRoutes.ThankYou, {replace : true, state: { capturedUrl, imageName, sendImage, userVideoBlob }});

        // setUploading(true);

       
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

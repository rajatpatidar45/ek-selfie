import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
// import { useTranslation } from '../hooks/useTranslation'
import { CameraTypes, PageRoutes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { Artist } from '../models/Artist'
import { Locals } from '../helpers/Storage'
import { MediaApi } from '../Apis/PROXClient'
import { Media } from '../models/Media'
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import { AppSettingApi } from '../Apis/PROXClient'
import { BackgroundApi } from '../Apis/PROXClient';
import TagManager from 'react-gtm-module';
import ImageLoader from '../components/common/ImageLoader'
// import { Filter } from '../interface/FilterServiceInterface'; 

const BackgroundPage = ({
    artistState,
}: { artistState?: ArtistState }) => {
    // const { translation } = useTranslation()
    const navigate = useNavigate()
    const { t, i18n } = useTranslation();

    const windowSizes = useWindowSize()

    const [isLoading, setLoading] = useState(false)
    const [isLoadingMedia, setLoadingMedia] = useState(false)
    const [selectedArtists, setSelectedArtists] = useState<Artist[]>([])
    const [canBeSelect, setCanBeSelect] = useState<number[]>([])

    const [medias, setMedias] = useState<Media[]>([])
    const [selectedMedia, setSelectedMedia] = useState<Media | null>()

    const [maxListheight, setMaxListHeight] = useState('0px')

    const cameraType = localStorage.getItem(Locals.CAMERA_TYPE);
    const [selectedCameraType, setCameraType] = useState(cameraType ?? 'portrait');

    const handType = localStorage.getItem(Locals.HAND_TYPE);
    const [selectedHandType, setHandType] = useState(handType ?? 'left');

    const teamName = localStorage.getItem(Locals.TEAM_NAME);
    const [selectedTeamName, setTeamname] = useState(teamName ? teamName.replace(" ", "_").toLowerCase() : 'red_devils');
    const [backgrounds, setBackgrounds] = useState<Filter[]>([]);
    const [appSettings, setAppSettings] = useState<any>({});
    const [error, setError] = useState<string | null>(null);
    const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});
    const [showPrompt, setShowPrompt] = useState(false);
    const [promptValue, setPromptValue] = useState("");


    // select bg
    const [backgroundImage, setBackgroundImage] = useState<Filter>()

    // const backgroundImage2 = localStorage.getItem('backgroundImage');
    //

    // useEffect(() => {
    //     setLoading(artistState?.loading ?? false)
    // }, [artistState])

    useEffect(() => {
        setLoadingMedia(true)
        const query = 'camera_type=' + selectedCameraType + '&locale=' + i18n.language;
        MediaApi.getMedias(query).then((m) => {
            const resMedias: Array<Media> = m.data ?? [];
            //console.log("resMedias", resMedias);
            const availablemediaItemsAfterFilter = resMedias.filter((c) => {
                if (selectedCameraType === CameraTypes.SELFIE) {
                    return selectedCameraType === c.camera_type && selectedHandType === c.hand_type;
                }

                return selectedCameraType === c.camera_type;
            })

            //console.log("availablemediaItemsAfterFilter", availablemediaItemsAfterFilter);
            const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
            //console.log("canBeSelectIds", canBeSelectIds);
            setCanBeSelect(canBeSelectIds ?? []);

            setMedias(resMedias ?? [])
            setLoadingMedia(false)
        }).catch((err) => {
            console.log(err)
            setLoadingMedia(false)
        })
    }, [])

    const Loading = <Loader text={t('choose_artist.loading')} />

    useEffect(() => {

        /** Getting ids of selected artists */
        const seletedArtistsIds = selectedArtists.map(sa => sa.id);

        /** Filtering all those medias where all seletedArtistsIds are available. */
        const availablemediaItemsAfterFilter = medias.filter((c) => {
            if (selectedCameraType === CameraTypes.SELFIE) {
                return selectedCameraType === c.camera_type && selectedHandType === c.hand_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
            }

            return selectedCameraType === c.camera_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
        });

        /** Storing in the state all players ids which is making combinations to selectedArtists */
        const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
        setCanBeSelect(canBeSelectIds ?? []);

        /** Finding first media where criteria met. */
        const findFirstMediaOfSelectedPlayers = availablemediaItemsAfterFilter.find(av => {
            return av.players_ids?.sort().join(',') === seletedArtistsIds?.sort()?.join(',');
        });

        if (findFirstMediaOfSelectedPlayers) {
            setSelectedMedia(findFirstMediaOfSelectedPlayers);
        } else {
            setSelectedMedia(null);
        }
    }, [selectedArtists])

    const handleTakePhoto = () => {
        localStorage.setItem('ai_background', 'false');
        localStorage.setItem('standard_background', 'false');
        backgrounds.forEach(backgroundImage => {
            TagManager.dataLayer({
                dataLayer: {
                    event: 'background_selected',
                    background_name: backgroundImage?.name,
                },
            });
        });
        // console.log('inside hadleTakePhoto');
        // ✅ Save selected background to localStorage here
        if (backgroundImage) {
            localStorage.setItem('backgroundImage', JSON.stringify(backgroundImage));
            // LocalStorage.setBackgroundImage(backgroundImage);
        }
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    }

    const handleTakePromptPhoto = () => {
        // console.log('inside handleTakePromptPhoto');

        localStorage.setItem('ai_background', 'true');
        localStorage.setItem('standard_background', 'false');
        localStorage.setItem('prompt', JSON.stringify(promptValue));
        // ✅ Save selected background to localStorage here
        // if (backgroundImage) {
        //     localStorage.setItem('backgroundImage', JSON.stringify(backgroundImage));
        //     // LocalStorage.setBackgroundImage(backgroundImage);
        // }
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    }

    const handleTakeStandardPhoto = () => {
        localStorage.setItem('standard_background', 'true');
        localStorage.setItem('ai_background', 'false');
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    };
    const handleTakeVideo = () => {
        navigate(PageRoutes.WebcamRecorder);    
    }

    useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.arrow')?.clientHeight ?? 48;
            const HeadingHeight = document.querySelector('.question-section')?.clientHeight ?? 72;
            const FixedBottomContainer = document.querySelector('.fixed-bottom-container')?.clientHeight ?? 150;

            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight - FixedBottomContainer) + 'px');
        }, 1000)
    }, [windowSizes])

    useEffect(() => {
        AppSettingApi.getSettings()
            .then((res) => {
                console.log("app settings", res?.data);
                setAppSettings(res.data);
            })
            .catch((err) => {
                console.error(err);
            });
    }, []);

    useEffect(() => {
        setLoading(true)
        // const selectedMediaConbination = localStorage.getItem('SelectedMedia');
        const camera_type = localStorage.getItem("CameraType") || "";
        // const mediaId = selectedMediaConbination ? JSON.parse(selectedMediaConbination).id : 0;
        BackgroundApi.getBackgrounds(camera_type)
            .then((res) => {
                setBackgrounds(res.data.data);
                setLoading(false);
            })
            .catch((err) => {
                console.error(err);
                setError('Failed to fetch backgrounds');
                setLoading(false);
            });
    }, []);

    // if (loading) return <div>Loading...</div>; 
    if (error) return <div>{error}</div>;

    if (isLoading) {
        return <Loader text={t('choose_bg.loading')} />;
    }

    return (
        <div>
            {backgrounds.length === 0 ? (
                <>
                    {appSettings?.is_no_background === '1' || appSettings?.is_generate_background === '1' ? (
                        <div className="container">
                            <div className="arrow">
                                <BackArrow onClick={() => navigate(PageRoutes.Artists)} />
                            </div>
                            <div className="question-section">
                                <h3 className="question">{t('choose_bg.select_a_background')}</h3>
                            </div>
                            <div className="players-section">
                                {appSettings?.is_no_background === '1' && (
                                    <div className="text-center players-div">
                                        <LazyLoadImage
                                            src={appSettings?.no_background_image || "/images/no-background.png"}
                                            alt="standard background"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => handleTakeStandardPhoto()}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">no background</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_generate_background === '1' && (
                                    <div className="text-center players-div">
                                        <LazyLoadImage
                                            src={appSettings?.generate_background_image || "/images/generate-background.png"}
                                            alt="generate background"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => setShowPrompt(true)}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">generate background</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="text-center">data is not available</div>
                    )}
                </>
            ) : (
                <section
                    className="proximus-form-section artist-screen"
                >
                    <div className="arrow">
                        <BackArrow onClick={() => navigate(PageRoutes.Artists)} />
                    </div>
                    <div className="container">
                        <div className="question-section">
                            <h3 className="question">{t('choose_bg.select_a_background')}</h3>
                        </div>
                        <div className="players-section-wrapper">
                            <div className="players-section">
                                {appSettings?.is_no_background === '1' && (
                                    <div className="text-center players-div">
                                        <LazyLoadImage
                                            src={appSettings?.no_background_image || "/images/no-background.png"}
                                            alt="no background"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => handleTakeStandardPhoto()}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">no background</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_generate_background === '1' && (
                                    <div className="text-center players-div">
                                        <LazyLoadImage
                                            src={appSettings?.generate_background_image || "/images/generate-background.png"}
                                            alt="generate background"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => setShowPrompt(true)}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">generate background</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                                    <div className="text-center players-div">
                                        <LazyLoadImage
                                            src="/images/take-video.png"
                                            alt="shoot -reel"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => handleTakeVideo()}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">Shoot reel</p> {/* show name too */}
                                        </div>
                                    </div>
                                {backgrounds.map((bg) => (
                                    <div
                                        className={`text-center players-div ${backgroundImage?.id === bg.id ? 'selected' : ''}`}
                                        key={bg.id}
                                        style={{ position: 'relative' }}
                                    >
                                        {!imageLoaded[bg.id] && (
                                            <div className="image-loader-wrapper">
                                                <ImageLoader />
                                            </div>
                                        )}

                                        <LazyLoadImage
                                            src={bg.background_image_url}
                                            alt={bg.name}
                                            className="player-img"
                                            effect="blur"
                                            afterLoad={() => setImageLoaded(prev => ({ ...prev, [bg.id]: true }))}
                                            onClick={() => {
                                                if (backgroundImage?.id === bg.id) {
                                                    setBackgroundImage(null);
                                                } else {
                                                    setBackgroundImage(bg);
                                                }
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{bg.name}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                    <div className="fixed-bottom-container">
                        {(backgroundImage?.id ?? 0) > 0 &&
                            <div className="player-btn text-center">
                                <button type="button" onClick={() => handleTakePhoto()} className="main-btn">
                                    {/* {!selectedMedia ? t('choose_artist.confirm') : t('choose_artist.take_photo')} */}
                                    {t('choose_artist.confirm')}

                                </button>
                            </div>
                        }
                    </div>


                </section>
            )}
            {showPrompt && (
                <div className="prompt-overlay">
                    <div className="prompt-modal">
                        <button
                            className="close-btn"
                            onClick={() => setShowPrompt(false)}
                        >
                            ✕
                        </button>

                        <h4 className="prompt-title">
                            {t('choose_bg.prompt_heading')}
                        </h4>

                        <input
                            type="text"
                            className="prompt-input mb-1"
                            value={promptValue}
                            onChange={e => setPromptValue(e.target.value)}
                            placeholder={t('choose_bg.prompt_placeholder')}
                            onKeyDown={e => {
                                if (e.key === ',') {
                                    e.preventDefault();
                                }
                            }}
                            autoFocus
                        />
                        <p className='mb-4 text-note text-muted'>{t('choose_bg.prompt_warning')}</p>

                        <div className="prompt-btn-wrapper mt-2">
                            <button
                                className="main-btn confirm-btn"
                                onClick={() => {
                                    handleTakePromptPhoto();
                                    setShowPrompt(false);
                                }}
                            >
                                Confirm
                            </button>
                        </div>
                    </div>
                </div>
            )}

        </div >
    );
}

export default withArtists(BackgroundPage)








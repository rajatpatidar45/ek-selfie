import React, { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
import { Spinner } from '../components/common/Spinner'
// import { useTranslation } from '../hooks/useTranslation'
import { CameraTypes, PageRoutes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { Artist } from '../models/Artist'
import { Locals } from '../helpers/Storage';
import { MediaApi } from '../Apis/PROXClient'
import { Media } from '../models/Media'
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import { AppSettingApi } from '../Apis/PROXClient'
import { BackgroundApi } from '../Apis/PROXClient';
import TagManager from 'react-gtm-module';
import { getAppSettingsAsync } from '../services/appSettingService'
import ImageLoader from '../components/common/ImageLoader'
import { set } from 'date-fns'
import { SplashScreen } from '../components/SplashScreen';
import { useSplashUi } from '../context/SplashUiContext'
import NotificationModel from '../components/NotificationModel'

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

    // const [medias, setMedias] = useState<Media[]>([])
    // const [selectedMedia, setSelectedMedia] = useState<Media | null>()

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
    const [isStandardBackgroundSelected, setIsStandardBackgroundSelected] = useState(false);
    const [isGenerateBackgroundSelected, setIsGenerateBackgroundSelected] = useState(false);
    const [isShootReelSelected, setIsShootReelSelected] = useState(false);
    const [modal, setModal] = useState<{ show: boolean, message: string }>({ show: false, message: '' });
    const [isSubmitting, setSubmitting] = useState(false);
    const [isChecking, setChecking] = useState(false);
    const [modelmessage, setModelmessage] = useState<any>(null);
    const [currentMessage, setCurrentMessage] = useState<string>('');
    const [messageIndex, setMessageIndex] = useState<number>(0);
    const [isAnimating, setIsAnimating] = useState<boolean>(false);
    const [selectedPlayerNames, setSelectedPlayerNames] = useState<string[]>([]);
    const [videoStatus, setVideoStatus] = useState<string>('');
    const { setProcessing, setModalOpen } = useSplashUi();
    const [backgroundImage, setBackgroundImage] = useState<Filter>()
    const [locationName, setLocationName] = useState<string>('');
    const player_count = localStorage.getItem('selected_player_count');
    const locale = localStorage.getItem(Locals.SELECTED_LOCALE) || 'en';
    const [showBackgroundQuotes, setShowBackgroundQuotes] = useState('');

    useEffect(() => {
        setProcessing(
            videoStatus === "processing" ||
            videoStatus === "processing_started" ||
            videoStatus === "processing_running"
        );
    }, [videoStatus, setProcessing]);

    useEffect(() => {
        if (!player_count || Number(player_count) === 0) {
            navigate(PageRoutes.Artists);
        }
    }, [player_count, navigate]);

    useEffect(() => {
        setModalOpen(modal.show);
    }, [modal.show, setModalOpen]);

    useEffect(() => {
        return () => {
            setProcessing(false);
            setModalOpen(false);
        };
    }, [setProcessing, setModalOpen]);
            
    // useEffect(() => {
    //     setLoadingMedia(true)
    //     const query = 'camera_type=' + selectedCameraType + '&locale=' + i18n.language;
    //     MediaApi.getMedias(query).then((m) => {
    //         const resMedias: Array<Media> = m.data ?? [];
    //         const availablemediaItemsAfterFilter = resMedias.filter((c) => {
    //             if (selectedCameraType === CameraTypes.SELFIE) {
    //                 return selectedCameraType === c.camera_type && selectedHandType === c.hand_type;
    //             }

    //             return selectedCameraType === c.camera_type;
    //         })
    //         const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
    //         setCanBeSelect(canBeSelectIds ?? []);

    //         setMedias(resMedias ?? [])
    //         setLoadingMedia(false)
    //     }).catch((err) => {
    //         console.log(err)
    //         setLoadingMedia(false)
    //     })
    // }, [])
     useEffect(() => {
        const fetchAppSettings = async () => {
            try {
                const message = await getAppSettingsAsync();
                setModelmessage(message);
            } catch (error) {
                console.error('Failed to fetch app settings:', error);
            }
        };
        fetchAppSettings();
    }, []);
    const messages = React.useMemo(() => {
        if (!modelmessage) return [];
        const currentLocale = localStorage.getItem(Locals.SELECTED_LOCALE) || 'en';
        let backgroundImageName = '';
        if (locationName === 'standard_background') {
            backgroundImageName = 'Current Location';
        } else if (locationName === 'ai_background') {
            backgroundImageName = 'AI Generated';
        } else if (locationName === 'video_reel') {
            backgroundImageName = 'Video Reel';
        } else {
            backgroundImageName = locationName
        } 
        let baseMessages = [];
        if (currentLocale === 'fr') {
            baseMessages = [
                modelmessage.fr_video_notification_message_1,
                modelmessage.fr_video_notification_message_2,
                modelmessage.fr_video_notification_message_3
            ];
        } else if (currentLocale === 'nl') {
            baseMessages = [
                modelmessage.nl_video_notification_message_1,
                modelmessage.nl_video_notification_message_2,
                modelmessage.nl_video_notification_message_3
            ];
        } else if (currentLocale === 'de') {
            baseMessages = [
                modelmessage.de_video_notification_message_1,
                modelmessage.de_video_notification_message_2,
                modelmessage.de_video_notification_message_3
            ];
        } else {
            baseMessages = [
                modelmessage.video_notification_message_1,
                modelmessage.video_notification_message_2,
                modelmessage.video_notification_message_3
            ]; // Default to English (en)
        }
        baseMessages = baseMessages.filter(msg => msg && msg.trim() !== '');
        
        return baseMessages.map((msg, index) => {   // Handle distribution of player names across messages
            let processedMessage = msg;
            processedMessage = processedMessage.replace('{location}', backgroundImageName);  // Replace {location} with background image name
            
            if (selectedPlayerNames.length === 0) {
                return processedMessage;
            }
            if (selectedPlayerNames.length === 1) { // Single player - replace {Player} with the name
                const finalMessage = processedMessage.replace(/{player}/gi, selectedPlayerNames[0]);
                return finalMessage;
            }
            let currentPlayers;
            if (selectedPlayerNames.length === 2) {
                if (index < 2) { // 2 players: Message 1 shows player1, Message 2 shows player2, Message 3 shows original message
                    currentPlayers = [selectedPlayerNames[index]];
                } else {
                    const finalMessage = processedMessage.replace(/{player}/gi, selectedPlayerNames[0]); // Message 3 - return original message without {Player} replacement
                    return finalMessage;
                }
            } else if (selectedPlayerNames.length === 3) {
                currentPlayers = [selectedPlayerNames[index % 3]]; // 3 players: Each message shows one player
            } else if (selectedPlayerNames.length === 4) {  // 4 players: Message 1 shows 2 players, Message 2 shows 1, Message 3 shows 1
                if (index === 0) {
                    currentPlayers = selectedPlayerNames.slice(0, 2); // First 2 players
                } else if (index === 1) {
                    currentPlayers = [selectedPlayerNames[2]]; // 3rd player
                } else {
                    currentPlayers = [selectedPlayerNames[3]]; // 4th player
                }
            } else if (selectedPlayerNames.length === 1) {
                if (index === 0) {  // 1 player: Only first message shows the player
                    currentPlayers = [selectedPlayerNames[0]];
                } else {
                    return processedMessage;
                }
            } else {
                const playersPerMessage = Math.ceil(selectedPlayerNames.length / baseMessages.length);
                const startIndex = index * playersPerMessage;
                const endIndex = Math.min(startIndex + playersPerMessage, selectedPlayerNames.length);
                currentPlayers = selectedPlayerNames.slice(startIndex, endIndex);
                if (currentPlayers.length === 0) {
                    currentPlayers = [selectedPlayerNames[0]];
                }
            }
            if (currentPlayers.length === 0) {
                return processedMessage;
            }
            let playerNamesStr;
            if (currentPlayers.length === 1) {
                playerNamesStr = currentPlayers[0];
            } else if (currentPlayers.length === 2) {
                playerNamesStr = `${currentPlayers[0]} and ${currentPlayers[1]}`;
            } else {
                const allButLast = currentPlayers.slice(0, -1).join(', ');
                const last = currentPlayers[currentPlayers.length - 1];
                playerNamesStr = `${allButLast}, and ${last}`;
            }
            const finalMessage = processedMessage.replace(/{player}/gi, playerNamesStr);
            return finalMessage;
        });
    }, [modelmessage, selectedPlayerNames, locationName]);
    useEffect(() => {
        if (!modelmessage) return;
        if (messages.length === 0) return;
        const interval = setInterval(() => {
            setIsAnimating(true); // Start fade out
            setTimeout(() => {  // After fade out, change message and fade in
                setMessageIndex((prevIndex) => (prevIndex + 1) % messages.length);
                setIsAnimating(false);
            }, 500); // Half second for fade out
        }, 10000); // 10 seconds
        return () => clearInterval(interval);
    }, [modelmessage, selectedPlayerNames, messages.length]);

    useEffect(() => {
        if (!modelmessage) return;
        if (messages.length > 0) {
            setCurrentMessage(messages[messageIndex]);
        }
    }, [messageIndex, modelmessage, selectedPlayerNames, messages]);
    const extractPlayerNamesFromPayload = () => {
        const payload = getPayload();
        if (!payload) return;
        const playerIds: number[] = [];
        for (let i = 1; i <= 4; i++) {
            const playerId = payload[`player${i}`];
            if (playerId && typeof playerId === 'number') {
                playerIds.push(playerId);
            }
        }
        if (artistState?.artists && artistState.artists.length > 0) {
            const names = playerIds.map(id => {
                const artist = artistState.artists?.find(a => a.id === id);
                return artist ? artist.name || '' : '';
            }).filter(name => name !== '');
            setSelectedPlayerNames(names);
        }
    };
    useEffect(() => {
        extractPlayerNamesFromPayload();
    }, [artistState?.artists]);

    const Loading = <Loader text={t('choose_artist.loading')} />

    // useEffect(() => {
    //     const seletedArtistsIds = selectedArtists.map(sa => sa.id); /** Getting ids of selected artists */
    //     const availablemediaItemsAfterFilter = medias.filter((c) => { /** Filtering all those medias where all seletedArtistsIds are available. */
    //         if (selectedCameraType === CameraTypes.SELFIE) {
    //             return selectedCameraType === c.camera_type && selectedHandType === c.hand_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
    //         }

    //         return selectedCameraType === c.camera_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
    //     });
    //     const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);  /** Storing in the state all players ids which is making combinations to selectedArtists */
    //     setCanBeSelect(canBeSelectIds ?? []);
    //     const findFirstMediaOfSelectedPlayers = availablemediaItemsAfterFilter.find(av => {  /** Finding first media where criteria met. */
    //         return av.players_ids?.sort().join(',') === seletedArtistsIds?.sort()?.join(',');
    //     });

    //     if (findFirstMediaOfSelectedPlayers) {
    //         setSelectedMedia(findFirstMediaOfSelectedPlayers);
    //     } else {
    //         setSelectedMedia(null);
    //     }
    // }, [selectedArtists])

    const handleTakePhoto = () => {
        localStorage.setItem('ai_background', 'false');
        localStorage.setItem('standard_background', 'false');
        localStorage.setItem('video_reel', 'false');
        backgrounds.forEach(backgroundImage => {
            TagManager.dataLayer({
                dataLayer: {
                    event: 'background_selected',
                    background_name: backgroundImage?.name,
                },
            });
        });
        if (backgroundImage) {
            localStorage.setItem('backgroundImage', JSON.stringify(backgroundImage));
        }
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    }

    const handleTakePromptPhoto = () => {
        localStorage.setItem('ai_background', 'true');
        localStorage.setItem('standard_background', 'false');
        localStorage.setItem('video_reel', 'false');
        localStorage.setItem('prompt', JSON.stringify(promptValue));
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    }

    const handleTakeStandardPhoto = () => {
        localStorage.setItem('standard_background', 'true');
        localStorage.setItem('ai_background', 'false');
         localStorage.setItem('video_reel', 'false');
        if (selectedCameraType === CameraTypes.SELFIE) {
            navigate(PageRoutes.SelfieCamera);
        } else {
            navigate(PageRoutes.Liveview);
        }
    };
    const handleTakeVideo = () => {
        localStorage.setItem('standard_background', 'false');
        localStorage.setItem('ai_background', 'false');
        localStorage.setItem('video_reel', 'true');
        navigate(PageRoutes.WebcamRecorder);    
    }

    const proceedAfterVideoReady = () => {
        if (isStandardBackgroundSelected) {
            handleTakeStandardPhoto();
            return;
        }

        if (isGenerateBackgroundSelected) {
            handleTakePromptPhoto();
            setShowPrompt(false);
            return;
        }

        if (isShootReelSelected) {
            handleTakeVideo();
            return;
        }

        handleTakePhoto();
    };

    const fetchPlayerVideo = async (payload: Record<string, unknown>) => {
        const response = await fetch('/api/get-videos', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await response.json();
        const status = data?.data?.status;
        if (status === 'processing_running' || status === 'processing_started') {
            return { status: 'processing', data };
        }
        if (status === false) {
            return { status: 'error', data };
        }
        return { status: 'ready', data };
    };

    const getPayload = () => {
        const raw = localStorage.getItem(Locals.PLAYER_PAYLOAD);
        if (!raw) return null;
        try {
            return JSON.parse(raw);
        } catch {
            return null;
        }
    };
    const handleStoreBackgroundName = (BgName: string) => {
        console.log(BgName);
        setLocationName(BgName);
    }

    const handleConfirmSelection = async () => {
        if (isSubmitting) return;
        if (isGenerateBackgroundSelected) {  // If generate background is selected, show prompt instead of calling API
            setShowPrompt(true);
            return;
        }
        
        const payload = getPayload();
        if (!payload) {
            setModal({ show: true, message: 'Please select your artists again.' });
            return;
        }
        setSubmitting(true);
        try {
            const result = await fetchPlayerVideo(payload);
            setVideoStatus(result.status);
            if (result.status === 'processing') {
                setModal({ show: true, message: 'Processing time may vary depending on demand. We\'ll check automatically for you.' });
                return;
            }
            if (result.status === 'error') {
                setModal({ show: true, message: result?.data?.data?.message || 'Unable to process your request at this time.' });
                return;
            }
            localStorage.setItem('player_video', JSON.stringify(result.data));
            proceedAfterVideoReady();
        } catch (error) {
            setModal({ show: true, message: 'Unable to process your request at this time.' });
        } finally {
            setSubmitting(false);
        }
    };

    const handleCheckAgain = useCallback(async () => {
        if (isChecking) return;

        const payload = getPayload();
        if (!payload) {
            setModal({ show: true, message: 'Please select your artists again.' });
            return;
        }

        setChecking(true);
        try {
            const result = await fetchPlayerVideo(payload);

            if (result.status !== videoStatus) {
                setVideoStatus(result.status);
            }

            if (result.status === 'processing') {
                setModal({ show: true, message: 'Still processing. Please check again in a moment.' });
                return;
            }
            if (result.status === 'error') {
                setModal({ show: true, message: result?.data?.data?.message || 'Unable to process your request at this time.' });
                return;
            }
            localStorage.setItem('player_video', JSON.stringify(result.data));
            setModal({ show: false, message: '' });
            proceedAfterVideoReady();
        } catch (error) {
            setModal({ show: true, message: 'Unable to check status right now. Please try again.' });
        } finally {
            setChecking(false);
        }
    }, [isChecking, videoStatus]);

    useEffect(() => {
        if (videoStatus !== 'processing' || !modal.show) return;

        const intervalId = setInterval(() => {
            if (modal.show) {
                handleCheckAgain();
            }
        }, 20000);

        return () => clearInterval(intervalId);
    }, [videoStatus, handleCheckAgain, modal.show]);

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
                setAppSettings(res.data);
            })
            .catch((err) => {
                console.error(err);
            });
    }, []);

    useEffect(() => {
        setLoading(true)
        const camera_type = localStorage.getItem("CameraType") || "";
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
    if (error) return <div>{error}</div>;

    if (isLoading) {
        return <Loader text={'Loading Locations'} />;
    }

    let noBgName = appSettings?.no_background_name ?? 'No Background';
    if (locale === 'fr') noBgName = appSettings?.fr_no_background_name ?? noBgName;
    else if (locale === 'nl') noBgName = appSettings?.nl_no_background_name ?? noBgName;
    else if (locale === 'de') noBgName = appSettings?.de_no_background_name ?? noBgName;

    let generateBgName = appSettings?.generate_background_name ?? 'Generate Background';
    if (locale === 'fr') generateBgName = appSettings?.fr_generate_background_name ?? generateBgName;
    else if (locale === 'nl') generateBgName = appSettings?.nl_generate_background_name ?? generateBgName;
    else if (locale === 'de') generateBgName = appSettings?.de_generate_background_name ?? generateBgName;

    return (
        <div>
            <section className="proximus-form-section artist-screen">
                <div className="arrow">
                    <BackArrow onClick={() => navigate(PageRoutes.Artists)} />
                </div>
                <div className="container">
                    <div className="question-section artist-screen-ques">
                        <h3 className="question background-question">{t('choose_bg.i_want_to_be')}</h3>
                            <p className='bg-para'>{t('choose_bg.subtitle')}</p>
                    </div>
                    <div className="players-section-wrapper bg-pb-170" style={{ maxHeight: maxListheight }}  >
                        <div className="players-section">
                            {backgrounds.length === 0 && appSettings?.is_no_background === '0' && appSettings?.is_generate_background === '0' ? (
                                <div className="text-center">data is not available</div>
                            ) : (
                                <>
                                    {appSettings?.is_no_background === '1' && (
                                    <>
                                    <div>
                                        <div className={`text-center players-div player-img mx-auto ${isStandardBackgroundSelected ? 'selected' : ''}`}>
                                            <LazyLoadImage
                                                src={appSettings?.no_background_image || "/images/no-background.png"}
                                                alt="no background"
                                                className="player-img"
                                                effect="blur"
                                                onClick={() => {
                                                    setBackgroundImage(null);
                                                    setIsGenerateBackgroundSelected(false);
                                                    setIsShootReelSelected(false);
                                                    setIsStandardBackgroundSelected((prev) => !prev);
                                                    handleStoreBackgroundName('standard_background')
                                                    let bgQuotes = appSettings?.no_background_message ;
                                                    if (locale === 'fr' ) setShowBackgroundQuotes(appSettings?.fr_no_background_message);
                                                    else if (locale === 'nl') setShowBackgroundQuotes(appSettings?.nl_no_background_message);
                                                    else if (locale === 'de') setShowBackgroundQuotes(appSettings?.de_no_background_message);
                                                    else setShowBackgroundQuotes(bgQuotes);
                                                }}
                                            />
                                            <CheckPlayer />
                                        </div>
                                        <div className="head-div text-center">
                                            <p className="player-head light">{noBgName}</p>
                                        </div>
                                    </div>
                                    </>
                                    )}
                                    {appSettings?.is_generate_background === '1' && (
                                    <>
                                    <div>
                                        <div className={`text-center players-div player-img mx-auto ${isGenerateBackgroundSelected ? 'selected' : ''}`}>
                                            <LazyLoadImage
                                                src={appSettings?.generate_background_image || "/images/generate-background.png"}
                                                alt="generate background"
                                                className="player-img"
                                                effect="blur"
                                                onClick={() => {
                                                    setBackgroundImage(null);
                                                    setIsStandardBackgroundSelected(false);
                                                    setIsShootReelSelected(false);
                                                    setIsGenerateBackgroundSelected((prev) => !prev);
                                                    handleStoreBackgroundName('ai_background')
                                                    let bgQuotes = appSettings?.generate_background_message ;
                                                    if (locale === 'fr' ) setShowBackgroundQuotes(appSettings?.fr_generate_background_message);
                                                    else if (locale === 'nl') setShowBackgroundQuotes(appSettings?.nl_generate_background_message);
                                                    else if (locale === 'de') setShowBackgroundQuotes(appSettings?.de_generate_background_message);
                                                    else setShowBackgroundQuotes(bgQuotes);
                                                }}
                                            />
                                            <CheckPlayer />
                                        </div>
                                        <div className="head-div text-center">
                                            <p className="player-head light">{generateBgName}</p>
                                        </div>
                                    </div>
                                    </>
                                    )}
                                    {backgrounds.map((bg) => {
                                        let bgName = bg.name 
                                        if (locale === 'fr' ) bgName = bg.fr_name ?? bgName; 
                                        else if (locale === 'nl') bgName = bg.nl_name ?? bgName; 
                                        else if (locale === 'de') bgName = bg.de_name ?? bgName; 
                                        return (
                                        <>
                                            <div>
                                                <div
                                                    className={`text-center players-div player-img mx-auto ${backgroundImage?.id === bg.id ? 'selected' : ''}`}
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
                                                        alt={bgName}
                                                        className="player-img"
                                                        effect="blur"
                                                        afterLoad={() => setImageLoaded(prev => ({ ...prev, [bg.id]: true }))}
                                                        onClick={() => {
                                                            if (backgroundImage?.id === bg.id) {
                                                                setBackgroundImage(null);
                                                            } else {
                                                                setBackgroundImage(bg);
                                                            }
                                                            setIsStandardBackgroundSelected(false);
                                                            setIsGenerateBackgroundSelected(false);
                                                            setIsShootReelSelected(false);
                                                            handleStoreBackgroundName(bg.name)
                                                            let bgQuotes = bg?.message ;
                                                            if (locale === 'fr' ) setShowBackgroundQuotes(bg?.fr_message);
                                                            else if (locale === 'nl') setShowBackgroundQuotes(bg?.nl_message);
                                                            else if (locale === 'de') setShowBackgroundQuotes(bg?.de_message);
                                                            else setShowBackgroundQuotes(bgQuotes);
                                                        }}
                                                    />
                                                    <CheckPlayer />
                                                </div>
                                                <div className="head-div text-center">
                                                    <p className="player-head light">{bgName}</p>
                                                </div>
                                            </div>
                                        </>
                                        );
                                    })}
                                </>
                            )}
                        </div>
                    </div>
                </div>
                <div className="fixed-bottom-container">
                    {((backgroundImage?.id ?? 0) > 0 || isStandardBackgroundSelected || isGenerateBackgroundSelected || isShootReelSelected) &&
                        <div className="player-btn player-btn-2 text-center">
                            <p className='bg-para bg-para-2'>{showBackgroundQuotes}</p>
                            <button type="button" onClick={handleConfirmSelection} className="main-btn" disabled={isSubmitting}>
                                {t('choose_artist.confirm')}
                            </button>
                        </div>
                    }
                </div>
            </section>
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
                                onClick={async () => {
                                    setShowPrompt(false);
                                    
                                    const payload = getPayload();
                                    if (!payload) {
                                        setModal({ show: true, message: 'Please select your artists again.' });
                                        return;
                                    }
                                    setSubmitting(true);
                                    try {
                                        const result = await fetchPlayerVideo(payload);
                                        setVideoStatus(result.status);
                                        if (result.status === 'processing') {
                                            setModal({ show: true, message: 'Processing time may vary depending on demand. We\'ll check automatically for you.' });
                                            return;
                                        }
                                        if (result.status === 'error') {
                                            setModal({ show: true, message: result?.data?.data?.message || 'Unable to process your request at this time.' });
                                            return;
                                        }
                                        localStorage.setItem('player_video', JSON.stringify(result.data));
                                        handleTakePromptPhoto();
                                    } catch (error) {
                                        setModal({ show: true, message: 'Unable to process your request at this time.' });
                                    } finally {
                                        setSubmitting(false);
                                    }
                                }}
                            >
                                Confirm
                            </button>
                        </div>
                    </div>
                </div>
            )}
            {modal.show && (
                <NotificationModel 
                    currentMessage={currentMessage} 
                    isAnimating={isAnimating}
                    isChecking={isChecking}
                    handleCheckAgain={() => handleCheckAgain()} 
                    handleOverlayClick={() => setModal({ show: false, message: '' })} 
                />
            )}
            {isSubmitting && (
                <div className="modal-overlay-artist-page">
                    <div className="">
                        <Spinner animating={true} color="white" height="2rem" />
                    </div>
                </div>
            )}

        </div >
    );
}

export default withArtists(BackgroundPage)

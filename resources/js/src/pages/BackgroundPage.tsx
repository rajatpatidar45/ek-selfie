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
import { Locals } from '../helpers/Storage'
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

    useEffect(() => {
        setProcessing(
            videoStatus === "processing" ||
            videoStatus === "processing_started" ||
            videoStatus === "processing_running"
        );
    }, [videoStatus, setProcessing]);

    useEffect(() => {
        setModalOpen(modal.show);
    }, [modal.show, setModalOpen]);

    useEffect(() => {
        return () => {
            setProcessing(false);
            setModalOpen(false);
        };
    }, [setProcessing, setModalOpen]);
            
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
    const getMessagesWithPlayerNames = () => {
        if (!modelmessage) return [];
        // Get background image name from localStorage for {select location} replacement
        let backgroundImageName = '';
        if (locationName === 'standard_background') {
            console.log('we are inside else standard_background')
            backgroundImageName = 'Current Location';
        } else if (locationName === 'ai_background') {
            console.log('we are inside else ai_background')
            backgroundImageName = 'AI Generated';
        } else if (locationName === 'video_reel') {
            console.log('we are inside else video_reel')
            backgroundImageName = 'Video Reel';
        } else {
            console.log('we are inside else')
            console.log('locationName', locationName)
            backgroundImageName = locationName
        } 
        
        const baseMessages = [
            modelmessage.video_notification_message_1,
            modelmessage.video_notification_message_2,
            modelmessage.video_notification_message_3
        ].filter(msg => msg && msg.trim() !== '');
        console.log('Base messages:', baseMessages);
        
        // Handle distribution of player names across messages
        return baseMessages.map((msg, index) => {
            let processedMessage = msg;
            console.log(`Processing message ${index}:`, msg);
            
            // Replace {select location} with background image name
            processedMessage = processedMessage.replace('{select location}', backgroundImageName);
            console.log('After location replacement:', processedMessage);
            
            if (selectedPlayerNames.length === 0) {
                console.log('No player names found, returning message as-is');
                return processedMessage;
            }
            if (selectedPlayerNames.length === 1) {
                // Single player - replace {Player} with the name
                const finalMessage = processedMessage.replace(/{player}/gi, selectedPlayerNames[0]);
                console.log('Final message (single player):', finalMessage);
                return finalMessage;
            }
            // Multiple players - distribute according to specific rules
            let currentPlayers;
            if (selectedPlayerNames.length === 2) {
                // 2 players: Message 1 shows player1, Message 2 shows player2, Message 3 shows original message
                if (index < 2) {
                    currentPlayers = [selectedPlayerNames[index]];
                } else {
                    // Message 3 - return original message without {Player} replacement
                    const finalMessage = processedMessage.replace(/{player}/gi, selectedPlayerNames[0]);
                    console.log('Final message (2 players, message 3):', finalMessage);
                    return finalMessage;
                }
            } else if (selectedPlayerNames.length === 3) {
                // 3 players: Each message shows one player
                currentPlayers = [selectedPlayerNames[index % 3]];
            } else if (selectedPlayerNames.length === 4) {
                // 4 players: Message 1 shows 2 players, Message 2 shows 1, Message 3 shows 1
                if (index === 0) {
                    currentPlayers = selectedPlayerNames.slice(0, 2); // First 2 players
                } else if (index === 1) {
                    currentPlayers = [selectedPlayerNames[2]]; // 3rd player
                } else {
                    currentPlayers = [selectedPlayerNames[3]]; // 4th player
                }
            } else if (selectedPlayerNames.length === 1) {
                // 1 player: Only first message shows the player
                if (index === 0) {
                    currentPlayers = [selectedPlayerNames[0]];
                } else {
                    // Other messages - skip player replacement
                    console.log('Skipping player replacement for message', index);
                    return processedMessage;
                }
            } else {
                // For more than 4 players, distribute evenly
                const playersPerMessage = Math.ceil(selectedPlayerNames.length / baseMessages.length);
                const startIndex = index * playersPerMessage;
                const endIndex = Math.min(startIndex + playersPerMessage, selectedPlayerNames.length);
                currentPlayers = selectedPlayerNames.slice(startIndex, endIndex);
                if (currentPlayers.length === 0) {
                    currentPlayers = [selectedPlayerNames[0]];
                }
            }
            if (currentPlayers.length === 0) {
                console.log('No current players found');
                return processedMessage;
            }
            let playerNamesStr;
            if (currentPlayers.length === 1) {
                playerNamesStr = currentPlayers[0];
            } else if (currentPlayers.length === 2) {
                playerNamesStr = `${currentPlayers[0]} and ${currentPlayers[1]}`;
            } else {
                // For 3+ players, use commas and 'and' for the last one
                const allButLast = currentPlayers.slice(0, -1).join(', ');
                const last = currentPlayers[currentPlayers.length - 1];
                playerNamesStr = `${allButLast}, and ${last}`;
            }
            const finalMessage = processedMessage.replace(/{player}/gi, playerNamesStr);
            console.log('Final message (multiple players):', finalMessage);
            return finalMessage;
        });
    };
    useEffect(() => {
        if (!modelmessage) return;
        const messages = getMessagesWithPlayerNames();
        if (messages.length === 0) return;
        const interval = setInterval(() => {
            // Start fade out
            setIsAnimating(true);
            // After fade out, change message and fade in
            setTimeout(() => {
                setMessageIndex((prevIndex) => (prevIndex + 1) % messages.length);
                setIsAnimating(false);
            }, 500); // Half second for fade out
        }, 10000); // 10 seconds
        return () => clearInterval(interval);
    }, [modelmessage, selectedPlayerNames]);
    useEffect(() => {
        if (!modelmessage) return;
        const messages = getMessagesWithPlayerNames();
        if (messages.length > 0) {
            setCurrentMessage(messages[messageIndex]);
        }
    }, [messageIndex, modelmessage, selectedPlayerNames]);
    const extractPlayerNamesFromPayload = () => {
        const payload = getPayload();
        console.log('Payload from localStorage:', payload);
        if (!payload) return;
        const playerIds: number[] = [];
        // Extract player IDs from payload
        for (let i = 1; i <= 4; i++) {
            const playerId = payload[`player${i}`];
            if (playerId && typeof playerId === 'number') {
                playerIds.push(playerId);
            }
        }
        console.log('Extracted player IDs:', playerIds);
        // Get artist names from artistState using the player IDs
        if (artistState?.artists && artistState.artists.length > 0) {
            console.log('Available artists:', artistState.artists);
            const names = playerIds.map(id => {
                const artist = artistState.artists?.find(a => a.id === id);
                return artist ? artist.name || '' : '';
            }).filter(name => name !== '');
            console.log('Extracted player names:', names);
            setSelectedPlayerNames(names);
        }
    };
    useEffect(() => {
        extractPlayerNamesFromPayload();
    }, [artistState?.artists]);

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

    const proceedAfterVideoReady = () => {
        if (isStandardBackgroundSelected) {
            handleTakeStandardPhoto();
            return;
        }

        if (isGenerateBackgroundSelected) {
            setShowPrompt(true);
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
        }, 10000);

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
        // return <Loader text={t('choose_bg.loading')} />;
        return <Loader text={'Loading Locations'} />;
    }

    const handleOverlayClick = (e) => {
        if (e.target.id === 'modal-overlay-artist-page') {
            setModal({ show: false, message: '' });
        }
    };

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
                                    <div className={`text-center players-div ${isStandardBackgroundSelected ? 'selected' : ''}`}>
                                        <LazyLoadImage
                                            src={appSettings?.no_background_image || "/images/no-background.png"}
                                            alt="standard background"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => {
                                                setBackgroundImage(null);
                                                setIsGenerateBackgroundSelected(false);
                                                setIsShootReelSelected(false);
                                                setIsStandardBackgroundSelected((prev) => !prev);
                                                handleStoreBackgroundName('standard_background')
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.no_background_name ?? 'Current Background'}</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_generate_background === '1' && (
                                    <div className={`text-center players-div ${isGenerateBackgroundSelected ? 'selected' : ''}`}>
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
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.generate_background_name ?? 'Generate Background'}</p>
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_video_reel === '1' && (
                                    <div className={`text-center players-div ${isShootReelSelected ? 'selected' : ''}`}>
                                        <LazyLoadImage
                                            src={appSettings?.video_reel_image || "/images/take-video.png"}
                                            alt="shoot reel"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => {
                                                setBackgroundImage(null);
                                                setIsGenerateBackgroundSelected(false);
                                                setIsStandardBackgroundSelected(false);
                                                setIsShootReelSelected((prev) => !prev);
                                                handleStoreBackgroundName('video_reel')
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.video_reel_name ?? 'Shoot Reel'}</p>
                                        </div>
                                    </div>
                                )}
                            </div>
                            {((backgroundImage?.id ?? 0) > 0 || isStandardBackgroundSelected || isGenerateBackgroundSelected) && (
                                <div className="fixed-bottom-container">
                                    <div className="player-btn text-center">
                                        <button type="button" onClick={handleConfirmSelection} className="main-btn" disabled={isSubmitting}>
                                            {t('choose_artist.confirm')}
                                        </button>
                                    </div>
                                </div>
                            )}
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
                            {/* <h3 className="question">{t('choose_bg.select_a_background')}</h3> */}
                            <h3 className="question">{'I want to be in ....'}</h3>
                        </div>
                        <div className="players-section-wrapper">
                            <div className="players-section">
                                {appSettings?.is_no_background === '1' && (
                                    <div className={`text-center players-div ${isStandardBackgroundSelected ? 'selected' : ''}`}>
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
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.no_background_name ?? 'Current Background'}</p> {/* show name too */}
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_generate_background === '1' && (
                                    <div className={`text-center players-div ${isGenerateBackgroundSelected ? 'selected' : ''}`}>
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
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.generate_background_name ?? 'Generate Background'}</p>
                                        </div>
                                    </div>
                                )}
                                {appSettings?.is_video_reel === '1' && (
                                    <div className={`text-center players-div ${isShootReelSelected ? 'selected' : ''}`}>
                                        <LazyLoadImage
                                            src={appSettings?.video_reel_image || "/images/take-video.png"}
                                            alt="shoot reel"
                                            className="player-img"
                                            effect="blur"
                                            onClick={() => {
                                                setBackgroundImage(null);
                                                setIsGenerateBackgroundSelected(false);
                                                setIsStandardBackgroundSelected(false);
                                                setIsShootReelSelected((prev) => !prev);
                                                handleStoreBackgroundName('video_reel')
                                            }}
                                        />
                                        <CheckPlayer />
                                        <div className="head-div text-center">
                                            <p className="player-head">{appSettings?.video_reel_name ?? 'Shoot Reel'}</p>
                                        </div>
                                    </div>
                                )}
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
                                                setIsStandardBackgroundSelected(false);
                                                setIsGenerateBackgroundSelected(false);
                                                setIsShootReelSelected(false);
                                                handleStoreBackgroundName(bg.name)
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
                        {((backgroundImage?.id ?? 0) > 0 || isStandardBackgroundSelected || isGenerateBackgroundSelected || isShootReelSelected) &&
                            <div className="player-btn text-center">
                                <button type="button" onClick={handleConfirmSelection} className="main-btn" disabled={isSubmitting}>
                                    {/* {!selectedMedia ? t('choose_artist.confirm') : t('choose_artist.take_photo')} */}
                                    {t('choose_artist.confirm')}

                                </button>
                            </div>
                        }
                    </div>


                </section>
            )}
            {modal.show && (
                <>
                <div className='modal-overlay-artist-page' id='modal-overlay-artist-page' onClick={handleOverlayClick}>
                    <div
                        className="modal-container "
                        id="modal"
                        role="dialog"
                        aria-modal="true"
                        tabIndex={-1}
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className='model-header'>
                            <header className="title">
                                <span className="emoji">
                                     <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        width={24}
                                        height={24}
                                        viewBox="0 0 100 100"
                                        style={{ enableBackground: "new 0 0 512 512" }}
                                        xmlSpace="preserve"
                                        >
                                        <g>
                                            <g style={{ fill: "#f9c442", opacity: 1 }}>
                                            <path d="M36.98 37.41s20.28 20.36 20.4 28.92-20.71 28.76-20.71 28.76 20.2-20.82 28.76-20.7 28.92 20.4 28.92 20.4-20.28-20.36-20.4-28.92 20.71-28.76 20.71-28.76-20.2 20.82-28.76 20.7-28.92-20.4-28.92-20.4z" />
                                            <path d="M9.57 11s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73C14.22 15.63 9.57 11 9.57 11z" />
                                            <path d="M79.39 29.04s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73-6.61-4.66-6.61-4.66z" />
                                            <path d="M4.74 49.11s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47c1.43.02 4.84 3.41 4.84 3.41s-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
                                            <path d="M86 68.88s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47 4.84 3.41 4.84 3.41-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
                                            <path d="M31.26 10.52S44.3 23.61 44.38 29.11 31.06 47.6 31.06 47.6s12.99-13.39 18.49-13.31 18.59 13.12 18.59 13.12S55.1 34.32 55.02 28.82s13.32-18.49 13.32-18.49-12.99 13.39-18.49 13.31-18.59-13.12-18.59-13.12z" />
                                            <path d="M20.04 66.23s8.7 8.73 8.75 12.41-8.89 12.34-8.89 12.34 8.67-8.93 12.34-8.88 12.41 8.75 12.41 8.75-8.7-8.73-8.75-12.41 8.89-12.34 8.89-12.34-8.67 8.93-12.34 8.88-12.41-8.75-12.41-8.75z" />
                                            </g>
                                        </g>
                                        </svg>
                                </span>
                                <span>Magic in progress</span>
                            </header>
                            <p className="subtitle" aria-live="polite">
                            We're putting your video together.
                            </p>
                        </div>
                        <div className="spinner"></div>
                            <div className="side-stars left">
                                {[
                                { x: "-74px", y: "-18px", s: 1, d: "0ms" },
                                { x: "-62px", y: "14px", s: 0.9, d: "120ms" },
                                { x: "-48px", y: "-36px", s: 0.7, d: "260ms" },
                                { x: "-86px", y: "28px", s: 0.8, d: "420ms" },
                                { x: "-52px", y: "42px", s: 0.7, d: "640ms" }
                                ].map((s, i) => (
                                <span
                                    key={i}
                                    style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
                                />
                                ))}
                            </div>
                            <div className="side-stars right">
                                {[
                                { x: "74px", y: "-18px", s: 1, d: "80ms" },
                                { x: "62px", y: "12px", s: 0.9, d: "240ms" },
                                { x: "48px", y: "-34px", s: 0.7, d: "380ms" },
                                { x: "86px", y: "26px", s: 0.8, d: "540ms" },
                                { x: "52px", y: "40px", s: 0.7, d: "760ms" }
                                ].map((s, i) => (
                                <span
                                    key={i}
                                    style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
                                />
                                ))}
                            </div>
                        <p className="expected">
                        Expected time: <strong>about 2 minutes</strong>
                        </p>
                           <p className="fun" >
							<span className={isAnimating ? 'fade-out' : 'swap'}>
								{currentMessage}
							</span>
						</p>
                        <button className="primary" onClick={handleCheckAgain} disabled={isChecking} aria-busy={isChecking}>
                            <span className="btnlabel">{isChecking ? 'Checking...' : 'Check again'}</span>
                        </button>
                    </div>
                </div>
                </>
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

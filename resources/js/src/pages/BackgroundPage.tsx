import React, { useEffect, useState } from 'react'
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
import { Locals } from '../helpers/Storage';
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import { BackgroundApi } from '../Apis/PROXClient';
import TagManager from 'react-gtm-module';
import { useAppSelector } from '../redux/store';
import ImageLoader from '../components/common/ImageLoader'
import { useSplashUi } from '../context/SplashUiContext'
import NotificationModel from '../components/NotificationModel'
import { IS_KIOSK_MODE } from '../helpers/constants';
import SEOTitle from '../components/SEOTitle'

const SINGLE_PLAYER_GRAMMAR_REPLACEMENTS: Array<{ pattern: RegExp; replacement: string }> = [
    { pattern: /\bare\b/g, replacement: 'is' },
    { pattern: /\bAre\b/g, replacement: 'Is' },
    { pattern: /\bhave\b/g, replacement: 'has' },
    { pattern: /\bHave\b/g, replacement: 'Has' },
    { pattern: /\bdo\b/g, replacement: 'does' },
    { pattern: /\bDo\b/g, replacement: 'Does' },
    //fr
    { pattern: /\bsont\b/g, replacement: 'est' },
    { pattern: /\bSont\b/g, replacement: 'Est' },
    { pattern: /\bpréparent\b/g, replacement: 'prépare' },
    { pattern: /\bPréparent\b/g, replacement: 'Prépare' },
    //nl
    { pattern: /\bzijn\b/g, replacement: 'is' },
    { pattern: /\bZijn\b/g, replacement: 'Is' },
    { pattern: /\bmaken\b/g, replacement: 'maakt' },
    { pattern: /\bMaken\b/g, replacement: 'Maakt' },
    //de
    { pattern: /\bsind\b/g, replacement: 'ist' },
    { pattern: /\bSind\b/g, replacement: 'Ist' },
    { pattern: /\bmachen\b/g, replacement: 'macht' },
    { pattern: /\bMachen\b/g, replacement: 'Macht' },
    { pattern: /\brichten\b/g, replacement: 'richtet' },
    { pattern: /\bRichten\b/g, replacement: 'Richtet' },
];

const BackgroundPage = ({
    artistState,
}: { artistState?: ArtistState }) => {
    // const { translation } = useTranslation()
    const navigate = useNavigate()
    const { t } = useTranslation();

    const windowSizes = useWindowSize()

    const [isLoading, setLoading] = useState(false)

    // const [medias, setMedias] = useState<Media[]>([])
    // const [selectedMedia, setSelectedMedia] = useState<Media | null>()

    const [maxListheight, setMaxListHeight] = useState('0px')

    const cameraType = localStorage.getItem(Locals.CAMERA_TYPE);
    const [selectedCameraType] = useState(cameraType ?? 'portrait');
    const [backgrounds, setBackgrounds] = useState<Filter[]>([]);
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
    const { appSettings } = useAppSelector((state) => state.appSettingsReducer);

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

    const messages = React.useMemo(() => {
        if (!appSettings) return [];
        const currentLocale = localStorage.getItem(Locals.SELECTED_LOCALE) || 'en';
        const backgroundImageName = locationName?.trim() || 'Current Location';
        const localePrefix = currentLocale === 'fr' ? 'fr_' : currentLocale === 'nl' ? 'nl_' : currentLocale === 'de' ? 'de_' : '';
        const messageSlots = [1, 2, 3];
        const usePluralTemplates = selectedPlayerNames.length > 1;
        const getTemplateForSlot = (slot: number, usePlural: boolean) => {
            const singularKey = `${localePrefix}video_notification_message_${slot}`;
            const pluralKey = `${singularKey}_plural`;
            const singularTemplate = appSettings?.[singularKey];
            const pluralTemplate = appSettings?.[pluralKey];
            if (usePlural && typeof pluralTemplate === 'string' && pluralTemplate.trim() !== '') {
                return pluralTemplate;
            }
            return singularTemplate;
        };

        const andWord = t('choose_bg.and', { defaultValue: 'and' });
        const formatPlayers = (players: string[]) => {
            if (players.length === 0) return '';
            if (players.length === 1) return players[0];
            if (players.length === 2) {
                return `${players[0]} ${andWord} ${players[1]}`;
            }
            const allButLast = players.slice(0, -1).join(', ');
            const last = players[players.length - 1];
            return `${allButLast}, ${andWord} ${last}`;
        };
        const adjustPluralTemplateToSinglePlayer = (message: string) => {
            return SINGLE_PLAYER_GRAMMAR_REPLACEMENTS.reduce((updatedMessage, { pattern, replacement }) => {
                return updatedMessage.replace(pattern, replacement);
            }, message);
        };
        
        return messageSlots.map((slot, index) => {
            let currentPlayers: string[] = [];
            if (selectedPlayerNames.length === 0) {
                currentPlayers = [];
            } else if (selectedPlayerNames.length === 1) {
                currentPlayers = [selectedPlayerNames[0]];
            } else if (selectedPlayerNames.length === 2) {
                if (index < 2) {
                    currentPlayers = [selectedPlayerNames[index]];
                } else {
                    currentPlayers = [selectedPlayerNames[0]];
                }
            } else if (selectedPlayerNames.length === 3) {
                currentPlayers = [selectedPlayerNames[index % 3]];
            } else if (selectedPlayerNames.length === 4) {
                if (index === 0) {
                    currentPlayers = selectedPlayerNames.slice(0, 2);
                } else if (index === 1) {
                    currentPlayers = [selectedPlayerNames[2]];
                } else {
                    currentPlayers = [selectedPlayerNames[3]];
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

            const template = getTemplateForSlot(slot, usePluralTemplates);
            if (typeof template !== 'string' || template.trim() === '') {
                return '';
            }

            const templateWithGrammar = usePluralTemplates && currentPlayers.length === 1
                ? adjustPluralTemplateToSinglePlayer(template)
                : template;

            return templateWithGrammar
                .replace(/{location}/gi, backgroundImageName)
                .replace(/{player}/gi, formatPlayers(currentPlayers));
        }).filter((msg) => msg.trim() !== '');
    }, [appSettings, selectedPlayerNames, locationName, t]);
    useEffect(() => {
        if (!appSettings) return;
        if (messages.length === 0) return;
        const interval = setInterval(() => {
            setIsAnimating(true); // Start fade out
            setTimeout(() => {  // After fade out, change message and fade in
                setMessageIndex((prevIndex) => (prevIndex + 1) % messages.length);
                setIsAnimating(false);
            }, 500); // Half second for fade out
        }, 10000); // 10 seconds
        return () => clearInterval(interval);
    }, [appSettings, selectedPlayerNames, messages.length]);

    useEffect(() => {
        if (!appSettings) return;
        if (messages.length > 0) {
            setCurrentMessage(messages[messageIndex]);
        }
    }, [messageIndex, appSettings, selectedPlayerNames, messages]);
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
        if (backgroundImage) {
            TagManager.dataLayer({
                dataLayer: {
                    event: 'background_selected',
                    background_name: backgroundImage?.name,
                },
            });
        }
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
        // console.log(BgName);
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
                setModal({ show: true, message: '' });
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

    const handleCheckAgain = async () => {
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
                setModal({ show: true, message: '' });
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
    };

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
        setLoading(true)
        const camera_type = localStorage.getItem("CameraType") || "";
        BackgroundApi.getBackgrounds(camera_type, IS_KIOSK_MODE)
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
            <SEOTitle title="Background " />
            <section className="proximus-form-section artist-screen">
                <div className="arrow">
                    <BackArrow onClick={() => navigate(PageRoutes.Artists)} />
                </div>
                <div className="container">
                    <div className="question-section artist-screen-ques">
                        <h3 className="question background-question">{t('choose_bg.i_want_to_be')}</h3>
                            {/* <p className='bg-para'>{t('choose_bg.subtitle')}</p> */}
                    </div>
                    <div className="players-section-wrapper bg-pb-170" style={{ maxHeight: maxListheight }}  >
                        <div className="players-section">
                            {backgrounds.length === 0 && appSettings?.is_no_background === '0' && appSettings?.is_generate_background === '0' ? (
                                <div className="w-100">
                                    <span className='background-not-avl'>
                                        {t('choose_bg.no_background_available')}
                                    </span>
                                </div>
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
                                                    handleStoreBackgroundName(noBgName)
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
                                                    handleStoreBackgroundName(generateBgName)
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
                                            <div key={bg.id}>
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
                                            setModal({ show: true, message: '' });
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
                    modalMessage={modal.message}
                    isAnimating={isAnimating}
                    isChecking={isChecking}
                    showCheckAgain={videoStatus === 'processing'}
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

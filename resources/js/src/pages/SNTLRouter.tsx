import React from 'react';
import { BrowserRouter, Routes, Route, useParams } from 'react-router-dom';
import { ToastContainer } from 'react-toastify';

import ArtistsPage from './ArtistsPage';
import Layout from './Layout';
import LiveViewPage from './LiveViewPage';
import PreviewPage from './PreviewPage';
import LanguageSelectPage from "./LanguageSelectPage";
import LiveViewVideoPage from './LiveViewVideoPage';
import WelcomeScreen from "./WelcomeScreen";
import ChooseLanguage from './ChooseLanguage';
import ChooseFunFactor from './ChooseFunFactor';
import ChooseFilter from './ChooseFilter';
import FilterCameraPage from './FilterCameraPage';

import { ThankYouPage } from './ThankyouPage';
import { PageRoutes } from '../models/RootEnum';

import 'react-toastify/dist/ReactToastify.css';
import Registration from './Registration';
import ChooseCameraType from './ChooseCameraType';
import ChooseArtists from './ChooseArtists';
import ChooseTeam from './ChooseTeam';
import ChooseHandType from './ChooseHandType';
import LiveViewVideoPageTest from './LiveViewVideoPageTest';
import LiveViewLandscape from './LiveViewLandscape';
import BackgroundPage from './BackgroundPage';
import VideoPage from './VideoPage';
import HighQualityCamera from './HighQualityCamera';

export default function SNTLRouter() {
	return (
		<BrowserRouter>
			<Routes>
				<Route path={PageRoutes.Root} element={<Layout />}>
					<Route index element={<ChooseLanguage />} />
					<Route path={PageRoutes.Language} element={<ChooseLanguage />} />
					<Route path={PageRoutes.FunFactor} element={<ChooseFunFactor />} />
					<Route path={PageRoutes.FILTERS} element={<ChooseFilter />} />
					<Route path={PageRoutes.FILTERS_CAMERA} element={<FilterCameraPage />} />
					<Route path={PageRoutes.TEAM} element={<ChooseTeam />} />
					<Route path={PageRoutes.Registration} element={<Registration artistState={undefined} />} />
					<Route path={PageRoutes.CameraType} element={<ChooseCameraType />} />
					<Route path={PageRoutes.HandType} element={<ChooseHandType />} />
					<Route path={PageRoutes.Artists} element={<ChooseArtists />} />
					<Route path={PageRoutes.Liveview} element={<LiveViewVideoPage />} />
					<Route path={PageRoutes.SelfieCamera} element={<LiveViewLandscape />} />
					<Route path={PageRoutes.LiveviewTest} element={<LiveViewVideoPageTest />} />
					{/* <Route path={PageRoutes.Liveview} element={<LiveViewPage />} /> */}
					{/* <Route path={PageRoutes.Preview} element={<PreviewPage />} /> */}
					<Route path={PageRoutes.ThankYou} element={<ThankYouPage />} />
					<Route path={PageRoutes.Background} element={<BackgroundPage />} />
					<Route path={PageRoutes.HighQualityCamera} element={<HighQualityCamera />} />
				</Route>
			</Routes>
			<ToastContainer />
		</BrowserRouter>
	);
}

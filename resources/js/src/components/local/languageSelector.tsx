import React from 'react';
import { useHistory } from 'react-router-dom';


const LanguageSelector = () => {
  const history = useHistory();

  const handleLanguageChange = (e) => {
    const selectedLanguage = e.target.value;
    const pathname = window.location.pathname;
    const search = window.location.search;
    const newPathname = `/${selectedLanguage}${pathname}${search}`;
    history.push(newPathname);
    window.location.reload(); // Refresh the page to load the new language resources
  };

  return (
    <div>
      <select onChange={handleLanguageChange}>
        <option value="en">English</option>
        <option value="fr">French</option>
        {/* Add more language options as needed */}
      </select>
    </div>
  );
};

export default LanguageSelector;
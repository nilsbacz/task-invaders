import 'bootstrap/dist/css/bootstrap.min.css';
import './styles/app.css';

import { initBoardPlayfield } from './board/playfield.js';
import { createButtonHoverObserver } from './ui/button-hover.js';
import { initStarfield } from './ui/starfield.js';

const buttonHover = createButtonHoverObserver();

initStarfield();
initBoardPlayfield(buttonHover);
buttonHover.observe(document);

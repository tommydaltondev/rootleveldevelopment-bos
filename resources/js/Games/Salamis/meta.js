// The Battle of Salamis: values shared by its pages.
export const GAME_TITLE = 'The Battle of Salamis';
export const BASE = '/salamis';

/** Browser tab title for a Salamis page. */
export const pageTitle = (title) => (title ? `${title} - ${GAME_TITLE}` : GAME_TITLE);

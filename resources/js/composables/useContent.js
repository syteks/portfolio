/**
 * Access to the portfolio content the backend bootstraps into the page.
 *
 * The Laravel view inlines the cached content document as
 * `window.__PORTFOLIO_CONTENT__` (see resources/views/app.blade.php), so the SPA
 * hydrates from it with no network round-trip and no publicly queryable API.
 * `structure` holds language-neutral data (formerly resources/js/data/*.js);
 * `messages` holds the per-locale prose, merged into vue-i18n at boot.
 */

const readContent = () => {
  const content = typeof window !== 'undefined' ? window.__PORTFOLIO_CONTENT__ : null;

  if (!content) {
    throw new Error('Portfolio content was not bootstrapped into the page (window.__PORTFOLIO_CONTENT__ is missing).');
  }

  return content;
};

/**
 * The full bootstrapped document. Used at boot to merge prose into vue-i18n.
 *
 * @return {{structure: object, messages: {en: object, fr: object}}}
 */
export const getPortfolioContent = () => readContent();

/**
 * Language-neutral content structure, mirroring the shape components previously
 * imported from resources/js/data/*.js.
 *
 * @return {{profile: object, skillCategories: Array, experiences: Array,
 *   education: Array, socials: Array, contacts: Array}}
 */
export function useContent() {
  const { structure } = readContent();

  return {
    profile: structure.profile,
    skillCategories: structure.skillCategories,
    experiences: structure.experiences,
    education: structure.education,
    socials: structure.socials,
    contacts: structure.contacts,
  };
}

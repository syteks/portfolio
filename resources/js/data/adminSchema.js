/**
 * Declarative field schema for the generic admin ResourceEditor. Each entry
 * describes one editable list resource: its API slug, human title, the ordered
 * fields to render (by field type), and a blank template for new rows.
 *
 * Field types map to components in components/admin/fields/. `optionsFrom`
 * pulls select options from another resource already loaded in the store.
 */
import { icons } from '@/data/icons';
import { socialIcons } from '@/data/socialIcons';

const toOptions = (values) => values.map((value) => ({ value, label: value }));

const ACCENTS = toOptions(['emerald', 'sky', 'violet', 'amber', 'rose']);
const LEVELS = toOptions(['Native', 'Good', 'Intermediate', 'Beginner']);
const JOURNEY_ICONS = toOptions(Object.keys(icons));
const SOCIAL_ICONS = toOptions(Object.keys(socialIcons));

const text = () => ({ en: '', fr: '' });
const tags = () => ({ en: [], fr: [] });

export const adminSchema = {
  'skill-categories': {
    title: 'Skill Categories',
    singular: 'category',
    summary: (item) => item.label?.en || item.slug,
    fields: [
      { name: 'slug', type: 'text', label: 'Slug (stable id)' },
      { name: 'variable', type: 'text', label: 'Variable (code identifier)' },
      { name: 'accent', type: 'select', label: 'Accent', options: ACCENTS },
      { name: 'label', type: 'bilingual-text', label: 'Label' },
    ],
    blank: () => ({ slug: '', variable: '', accent: 'emerald', label: text() }),
  },
  skills: {
    title: 'Skills',
    singular: 'skill',
    summary: (item) => item.name,
    groupBy: { field: 'skill_category_id', from: 'skill-categories' },
    fields: [
      { name: 'skill_category_id', type: 'select', label: 'Category', optionsFrom: 'skill-categories' },
      { name: 'name', type: 'text', label: 'Name' },
      { name: 'level', type: 'number', label: 'Level (0–100, blank = none)', min: 0, max: 100 },
      { name: 'icon', type: 'text', label: 'Icon name (defaults to the skill name)' },
    ],
    blank: () => ({ skill_category_id: null, name: '', level: null, icon: '' }),
  },
  education: {
    title: 'Education',
    singular: 'entry',
    summary: (item) => item.school,
    fields: [
      { name: 'school', type: 'text', label: 'School' },
      { name: 'link', type: 'text', label: 'Link' },
      { name: 'credential', type: 'bilingual-text', label: 'Credential' },
      { name: 'period', type: 'bilingual-text', label: 'Period' },
      { name: 'description', type: 'bilingual-textarea', label: 'Description' },
    ],
    blank: () => ({ school: '', link: '', credential: text(), period: text(), description: text() }),
  },
  'journey-steps': {
    title: 'Journey',
    singular: 'step',
    summary: (item) => item.title?.en,
    fields: [
      { name: 'icon', type: 'select', label: 'Icon', options: JOURNEY_ICONS },
      { name: 'title', type: 'bilingual-text', label: 'Title' },
      { name: 'era', type: 'bilingual-text', label: 'Era' },
      { name: 'description', type: 'bilingual-textarea', label: 'Description' },
      { name: 'tags', type: 'bilingual-tags', label: 'Tags' },
    ],
    blank: () => ({ icon: 'LightBulb', title: text(), era: text(), description: text(), tags: tags() }),
  },
  interests: {
    title: 'Interests',
    singular: 'interest',
    summary: (item) => item.label?.en || item.key,
    fields: [
      { name: 'key', type: 'text', label: 'Key (stable id)' },
      { name: 'is_main', type: 'toggle', label: 'Highlighted as main' },
      { name: 'label', type: 'bilingual-text', label: 'Label' },
    ],
    blank: () => ({ key: '', is_main: false, label: text() }),
  },
  'spoken-languages': {
    title: 'Languages',
    singular: 'language',
    summary: (item) => item.label?.en || item.key,
    fields: [
      { name: 'key', type: 'text', label: 'Key (stable id)' },
      { name: 'level', type: 'select', label: 'Level', options: LEVELS },
      { name: 'label', type: 'bilingual-text', label: 'Label' },
    ],
    blank: () => ({ key: '', level: 'Good', label: text() }),
  },
  socials: {
    title: 'Socials',
    singular: 'social link',
    summary: (item) => item.label,
    fields: [
      { name: 'label', type: 'text', label: 'Label' },
      { name: 'href', type: 'text', label: 'URL' },
      { name: 'icon', type: 'select', label: 'Icon', options: SOCIAL_ICONS },
    ],
    blank: () => ({ label: '', href: '', icon: 'Link' }),
  },
  contacts: {
    title: 'Contact Info',
    singular: 'contact',
    summary: (item) => item.label?.en || item.type,
    fields: [
      { name: 'type', type: 'text', label: 'Type (stable id, e.g. email)' },
      { name: 'value', type: 'text', label: 'Value' },
      { name: 'href', type: 'text', label: 'Link (optional)' },
      { name: 'icon', type: 'select', label: 'Icon', options: SOCIAL_ICONS },
      { name: 'label', type: 'bilingual-text', label: 'Label' },
    ],
    blank: () => ({ type: '', value: '', href: '', icon: 'Mail', label: text() }),
  },
};

export const resourceSlugs = Object.keys(adminSchema);

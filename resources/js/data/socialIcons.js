/**
 * Registry mapping a social link's icon name to its component. The content layer
 * references icons by name (a string from the backend); presentational components
 * resolve the component through getSocialIcon so the mapping lives in one place.
 */
import GitHub from '@components/core/svgs/GitHub.vue';
import LinkedIn from '@components/core/svgs/LinkedIn.vue';
import Instagram from '@components/core/svgs/Instagram.vue';
import Mail from '@components/core/svgs/Mail.vue';
import Link from '@components/core/svgs/Link.vue';

export const socialIcons = {
  GitHub,
  LinkedIn,
  Instagram,
  Mail,
  Link,
};

export const getSocialIcon = (name) => socialIcons[name] ?? Link;

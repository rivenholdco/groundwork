import voiceAnswer from './voice-answer';

document.addEventListener('alpine:init', () => window.Alpine.data('voiceAnswer', voiceAnswer));

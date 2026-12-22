import mask from '@alpinejs/mask';
import Alpine from 'alpinejs';
import photoPicker from './photo-picker';

window.Alpine = Alpine;

Alpine.plugin(mask);
Alpine.data('photoPicker', photoPicker);

Alpine.start();

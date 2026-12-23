import mask from '@alpinejs/mask';
import Alpine from 'alpinejs';
import photoPicker from './photo-picker';
import preventDoubleSubmit from './prevent-double-submit';

window.Alpine = Alpine;

Alpine.plugin(mask);
Alpine.data('photoPicker', photoPicker);

Alpine.start();

preventDoubleSubmit();

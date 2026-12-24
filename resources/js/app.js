import mask from '@alpinejs/mask';
import Alpine from 'alpinejs';
import photoPicker from './photo-picker';
import preventDoubleSubmit from './prevent-double-submit';
import tripForm from './trip-form';
import zipCode from './zip-code';

window.Alpine = Alpine;

Alpine.plugin(mask);
Alpine.data('photoPicker', photoPicker);
Alpine.data('tripForm', tripForm);
Alpine.data('zipCode', zipCode);

Alpine.start();

preventDoubleSubmit();

import mask from '@alpinejs/mask';
import Alpine from 'alpinejs';
import clientPicker from './client-picker';
import contractCancellation from './contract-cancellation';
import drawer from './drawer';
import phoneInput from './phone-input';
import photoPicker from './photo-picker';
import preventDoubleSubmit from './prevent-double-submit';
import priceInput from './price-input';
import saleForm from './sale-form';
import tripForm from './trip-form';
import unsavedChanges from './unsaved-changes';
import zipCode from './zip-code';

window.Alpine = Alpine;

Alpine.plugin(mask);
Alpine.data('clientPicker', clientPicker);
Alpine.data('contractCancellation', contractCancellation);
Alpine.data('drawer', drawer);
Alpine.data('phoneInput', phoneInput);
Alpine.data('photoPicker', photoPicker);
Alpine.data('priceInput', priceInput);
Alpine.data('saleForm', saleForm);
Alpine.data('tripForm', tripForm);
Alpine.data('unsavedChanges', unsavedChanges);
Alpine.data('zipCode', zipCode);

Alpine.start();

preventDoubleSubmit();

import {register} from '@wordpress/data';
import {registerPlugin} from '@wordpress/plugins';
import CurtainCallWorkspace from '../components/CurtainCallWorkspace';
import store from '../stores/relations-store';

register(store);

registerPlugin('ccwp-workspace', {
    render: CurtainCallWorkspace,
});

//

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
import './realtime';
import './edge-status';
import './offline-mode';
import './home-screen-tip';
import './rme-autosave';
import './rme-workspace';
import './voice-scribe';
import './booking-form';
import './patient-duplicates';
import './form-feedback';

// The branch PC copies its data in the background; reload until the copy is done so staff see the progress move.
if (document.querySelector('[data-edge-snapshot-progress]')) {
    setTimeout(() => window.location.reload(), 10000);
}

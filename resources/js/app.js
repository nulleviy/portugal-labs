import $ from 'jquery';
import 'bootstrap';

window.$ = window.jQuery = $;

$(() => {
    $('.delete-city').on('submit', function (event) {
        if (!window.confirm(this.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

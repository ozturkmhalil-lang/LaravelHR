/*
Author       : Dreamstechnologies
Template Name: Hr Vision - Bootstrap Admin Template
*/

(function () {
	"use strict";

	// Popover
	if (document.querySelector('.popover-list')) {
		var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
		var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
			return new bootstrap.Popover(popoverTriggerEl)
		})
	}

})();

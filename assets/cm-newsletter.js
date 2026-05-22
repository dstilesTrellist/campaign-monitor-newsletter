/* global cmNewsletter, jQuery */
( function ( $ ) {
    'use strict';

    $( document ).on( 'submit', '.cm-newsletter-form', function ( e ) {
        e.preventDefault();

        var $form      = $( this );
        var $email     = $form.find( '.cm-newsletter-email' );
        var $btn       = $form.find( '.cm-newsletter-btn' );
        var $msg       = $form.find( '.cm-newsletter-message' );
        var successMsg = $form.data( 'success' );
        var errorMsg   = $form.data( 'error' );

        $msg.removeClass( 'is-success is-error' ).text( '' );

        var email = $.trim( $email.val() );
        if ( ! email || ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
            $msg.addClass( 'is-error' ).text( 'Please enter a valid email address.' );
            $email.focus();
            return;
        }

        $btn.prop( 'disabled', true ).text( 'Please wait\u2026' );
        $email.prop( 'disabled', true );

        $.ajax( {
            url:    cmNewsletter.ajaxUrl,
            method: 'POST',
            data:   {
                action: 'cm_newsletter_subscribe',
                nonce:  cmNewsletter.nonce,
                email:  email,
            },
        } )
        .done( function ( response ) {
            if ( response.success ) {
                $msg.addClass( 'is-success' ).text( successMsg );
                $email.val( '' );
                $form.find( '.cm-newsletter-fields' ).hide();
            } else {
                var apiMsg = ( response.data && response.data.message ) ? response.data.message : errorMsg;
                $msg.addClass( 'is-error' ).text( apiMsg );
                $btn.prop( 'disabled', false ).text( $btn.data( 'original-text' ) || 'Subscribe' );
                $email.prop( 'disabled', false ).focus();
            }
        } )
        .fail( function () {
            $msg.addClass( 'is-error' ).text( errorMsg );
            $btn.prop( 'disabled', false );
            $email.prop( 'disabled', false ).focus();
        } )
        .always( function () {
            if ( ! $form.find( '.cm-newsletter-message' ).hasClass( 'is-success' ) ) {
                $btn.prop( 'disabled', false );
                $email.prop( 'disabled', false );
            }
        } );
    } );

    $( function () {
        $( '.cm-newsletter-btn' ).each( function () {
            $( this ).data( 'original-text', $( this ).text() );
        } );
    } );

} )( jQuery );

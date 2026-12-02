/**
 * Password Strength Meter
 *
 * @since 4.0.0
 */
jQuery( document ).ready(
	function ( $ ) {
		if ( globalThis.wp === undefined || ! wp.passwordStrength || globalThis.pwsL10n === undefined ) {
			return;
		}

		let config = globalThis.loginpressPasswordStrength || {};
		let blacklistedDefaults = Array.isArray( config.blacklistedWords ) ? config.blacklistedWords : [];
		let eventNamespace = '.loginpressPasswordStrength';
		let disableSubmit = config.disableSubmit !== false;

		function getBlacklistedWords( extraWords ) {
			let words = Array.isArray( extraWords ) ? extraWords.slice() : [];
			if ( typeof wp.passwordStrength.userInputDisallowedList === 'function' ) {
				words = words.concat( wp.passwordStrength.userInputDisallowedList() );
			}
			return words;
		}

		function isLearnDashRegistrationForm( $form ) {
			return $form.find( 'input[name=learndash-registration-form]' ).length > 0;
		}

		/**
		 * Checks the strength of a password and updates the UI accordingly.
		 *
		 * @since 4.0.0
		 * @param {jQuery} $pwd - jQuery object for the password input field.
		 * @param {jQuery} $confirmPwd - jQuery object for the confirm password input field.
		 * @param {jQuery} $strengthStatus - jQuery object for the password strength status element.
		 * @param {jQuery} $submitBtn - jQuery object for the submit button.
		 * @param {Array} extraBlacklisted - Additional disallowed words.
		 * @return {Int} The strength score of the password.
		 */
		function passwordStrengthValidator( $pwd, $confirmPwd, $strengthStatus, $submitBtn, extraBlacklisted ) {
			let pwd = $pwd.val();
			let confirmPwd = $confirmPwd.val() || '';
			let blacklistedWords = getBlacklistedWords( extraBlacklisted );
			let $form = $pwd.closest( 'form' );
			let blockSubmit = disableSubmit && ! isLearnDashRegistrationForm( $form );

			if ( blockSubmit ) {
				$submitBtn.attr( 'disabled', 'disabled' );
			}

			$strengthStatus.removeClass( 'short bad good strong' );

			let pwdStrength = wp.passwordStrength.meter( pwd, blacklistedWords, confirmPwd );

			switch ( pwdStrength ) {
				case 2:
					$strengthStatus.addClass( 'bad' ).html( pwsL10n.bad );
					break;
				case 3:
					$strengthStatus.addClass( 'good' ).html( pwsL10n.good );
					break;
				case 4:
					$strengthStatus.addClass( 'strong' ).html( pwsL10n.strong );
					break;
				case 5:
					$strengthStatus.addClass( 'short' ).html( pwsL10n.mismatch );
					break;
				default:
					$strengthStatus.addClass( 'short' ).html( pwsL10n.short );
			}

			if ( blockSubmit && pwdStrength >= 3 && confirmPwd.trim() !== '' ) {
				$submitBtn.removeAttr( 'disabled' );
			} else if ( ! blockSubmit ) {
				$submitBtn.prop( 'disabled', false ).removeClass( 'disabled' );
			}
			return pwdStrength;
		}

		$( 'body' ).on(
			'input' + eventNamespace + ' change' + eventNamespace,
			'input[name=loginpress-reg-pass], input[name=loginpress-reg-pass-2]',
			function () {
				var $form = $( this ).closest( 'form' );
				passwordStrengthValidator(
					$form.find( 'input[name=loginpress-reg-pass]' ),
					$form.find( 'input[name=loginpress-reg-pass-2]' ),
					$form.find( '#pass-strength-result, .loginpress-pass-strength-result' ).first(),
					$form.find( 'input[type=submit]' ),
					blacklistedDefaults
				);
			}
		);

		$( 'body' ).on(
			'input' + eventNamespace + ' change' + eventNamespace,
			'input[name=user_pass], input[name=user_confirm_pass]',
			function () {
				passwordStrengthValidator(
					$( this ).closest( 'form' ).find( 'input[name=user_pass]' ),
					$( this ).closest( 'form' ).find( 'input[name=user_confirm_pass]' ),
					$( this ).closest( 'form' ).find( '#pass-strength-result' ),
					$( this ).closest( 'form' ).find( 'input[type=submit]' ),
					blacklistedDefaults
				);
			}
		);

		if ( config.bindLearndash ) {
			$( 'body' ).on(
				'input' + eventNamespace + ' change' + eventNamespace,
				'input[name=password], input[name=confirm_password]',
				function () {
					var $form = $( this ).closest( 'form' );
					if ( ! isLearnDashRegistrationForm( $form ) ) {
						return;
					}

					// learndash_registerform uses LearnDash's own password strength meter.
					if ( $form.hasClass( 'ldregister' ) ) {
						return;
					}

					var $result = $form.find( '#pass-strength-result, .loginpress-pass-strength-result' ).first();
					if ( ! $result.length ) {
						$result = $( '<span class="loginpress-pass-strength-result" style="padding:3px 15px;width:100%;display:block;"></span>' );
						$form.find( 'input[name=confirm_password]' ).closest( 'p, div' ).after( $result );
					}

					passwordStrengthValidator(
						$form.find( 'input[name=password]' ),
						$form.find( 'input[name=confirm_password]' ),
						$result,
						$form.find( 'input[type=submit]' ),
						blacklistedDefaults
					);
				}
			);
		}

		// EDD uses edd_user_pass on its login form too. Only the register form has edd_user_pass2,
		// so bind to that form alone; otherwise typing a password disabled the "Log In" button.
		if ( config.bindEdd && $( 'input[name=edd_user_pass2]' ).length ) {
			$( 'body' ).on(
				'input' + eventNamespace + ' change' + eventNamespace,
				'input[name=edd_user_pass], input[name=edd_user_pass2]',
				function () {
					var $form = $( this ).closest( 'form' );
					var $confirm = $form.find( 'input[name=edd_user_pass2]' );
					if ( ! $confirm.length ) {
						return;
					}

					var $result = $form.find( '#pass-strength-result, .loginpress-pass-strength-result' ).first();
					if ( ! $result.length ) {
						$result = $( '<span class="loginpress-pass-strength-result" style="padding:3px 15px;width:100%;display:block;"></span>' );
						var $wrap = $confirm.closest( 'p, div', $form[ 0 ] );
						( $wrap.length ? $wrap : $confirm ).after( $result );
					}

					passwordStrengthValidator(
						$form.find( 'input[name=edd_user_pass]' ),
						$confirm,
						$result,
						$form.find( 'input[type=submit]' ),
						blacklistedDefaults
					);
				}
			);
		}
	}
);

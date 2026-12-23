<?php if(!session_id()) @session_start();
/* Temporary fix - Load missing class manually */
if (!class_exists('WC_Deprecated_Filter_Hooks')) {
    class WC_Deprecated_Filter_Hooks {}
}

/* Remove Cart Session While Switching */
add_action('shutdown', 'removeCartSessionWhileUserSwitchingFunc', 99);
function removeCartSessionWhileUserSwitchingFunc(){
	if(is_user_logged_in()){
		
		if(
			!current_user_can('administrator') && 
			!is_admin() &&
			isset($_GET['user_switched']) &&
			$_GET['user_switched'] == 'true'
		){
			$userID = get_current_user_id();
			$sessionHandlerObj = new WC_Session_Handler();
			$sessionObj = $sessionHandlerObj->get_session($userID);
			
			if(
				isset($sessionObj['cart']) &&
				!empty($sessionObj['cart'])
			){
				global $woocommerce;
				
				sleep(2);
				$sessionHandlerObj->delete_session($userID);
				sleep(2);
				$sessionHandlerObj->delete_session($userID);				
				sleep(2);
				$sessionHandlerObj->delete_session($userID);
				
				$currentPage = currentPageURL();
				$currentPage = explode("?", $currentPage);
				$currentPage = isset($currentPage[0]) ? $currentPage[0] : home_url();
				$woocommerce->cart->empty_cart();
				echo '<script type="text/javascript">window.location.href="'.$currentPage.'"</script>';
				exit;
			}
		}			
	}
}

add_action('after_setup_theme', 'updatingExtraMetaFunc');
function updatingExtraMetaFunc(){
	if(
		!is_admin() &&
		is_user_logged_in()
	){
		$isValid = 0;
		$userID = get_current_user_id();			
		$userObj = get_userdata($userID);
		
		if(
			isset($_POST['pwd']) &&
			!empty($_POST['pwd'])			
		){
			$isValid = wp_check_password($_POST['pwd'], $userObj->user_pass, $userObj->ID);
		}
		else if(
			!empty($userObj) &&
			isset($userObj->roles) &&
			in_array('administrator', (array)$userObj->roles)
		){
			$isValid = 1;
		}
		
		if($isValid){			
			$metaKeys = [
				'_secondartEmail',
				'billing_phone',
				'billing_company',
				'url',
				'description',
				'strategy_description'
			];
			
			foreach($metaKeys as $metaKey){			
				if(isset($_POST[$metaKey])) update_user_meta($userID, $metaKey, $_POST[$metaKey]);
			}
		}		
	}
}

add_action('personal_options_update', 'updateUserExtraMetaPersonalOptionsUpdateFunc');
add_action('edit_user_profile_update', 'updateUserExtraMetaEditUserProfileUpdateFunc' );

function updateUserExtraMetaPersonalOptionsUpdateFunc($userID){
	updateUserExtraMetaFunc($userID, 'personal_options_update');
}

function updateUserExtraMetaEditUserProfileUpdateFunc($userID){
	updateUserExtraMetaFunc($userID, 'edit_user_profile_update');
}

function updateUserExtraMetaFunc($userID, $type=''){
	if(isset($_POST['secondaryEmail'])){
		update_user_meta($userID, '_secondartEmail', $_POST['secondaryEmail']);
	}		
	
	if(isset($_POST['customer_id'])){
		global $wpdb;
		$IDs = $wpdb->get_results("SELECT ID, id FROM ".$wpdb->prefix."mainly_challenges_users_status WHERE user_id = ".$userID);	
		
		if(!empty($IDs)){
			$currentDate = date("Y-m-d H:i:s");
			
			foreach($IDs as $ID){
				if(isset($ID->ID)){					
					$requestData = [
						'id' => $_POST['customer_id'],
						'updated_at' => $currentDate
					];
					
					$wpdb->update($wpdb->prefix."mainly_challenges_users_status", $requestData, ["ID" => $ID->ID]);
				}
			}
		}
		
		update_user_meta($userID, 'customer_id', $_POST['customer_id']);
	}
}

add_action('edit_user_profile', 'addUserExtraProfileFieldsFunc');
add_action('show_user_profile', 'addUserExtraProfileFieldsFunc');
function addUserExtraProfileFieldsFunc($userObj){
	$fieldHtml = '';
	$userRoles = getCurrentUserRoles();
	
	$fieldHtml .= '<div class="form-overlay">Please wait...</div>';
	$fieldHtml .= '<table class="form-table">';
		if(in_array("administrator", $userRoles)){
			global $wpdb;
			$newChallenges = $wpdb->get_results("SELECT * FROM ".$wpdb->prefix."challenges_users_status WHERE user_id = ".$userObj->ID);
			
			$fieldHtml .= '<tr>';
				$fieldHtml .= '<td colspan=2 style="padding-left:0px;">';
					$fieldHtml .= '<div class="password-change-log-wrapper">';
						$fieldHtml .= '<h2>Challenges</h2>';
						$fieldHtml .= '<table>';
							$fieldHtml .= '<thead>';
								$fieldHtml .= '<tr>';
									$fieldHtml .= '<th style="width:3%;">CID</th>';
									$fieldHtml .= '<th style="width:37%;">Name</th>';
									$fieldHtml .= '<th style="width:42%;">Comment</th>';
									$fieldHtml .= '<th style="width:7%;">Status</th>';
									$fieldHtml .= '<th style="width:11%;">Date</th>';
								$fieldHtml .= '</tr>';
							$fieldHtml .= '</thead>';
							$fieldHtml .= '<tbody>';
								if(!empty($newChallenges)){
									$challengeDefaultStats = [0, 3];
									$challengeFailedStats = [];
									
									foreach($newChallenges as $newChallenge){
										$challengeStatus = '';
										if(in_array($newChallenge->status, $challengeDefaultStats)) $challengeStatus = '<b class="response-status-success">In Progress</b>';
										else if($newChallenge->status == 1) $challengeStatus = '<b class="response-status-success">Passed</b>';
										else if($newChallenge->status == 2) $challengeStatus = '<b class="response-status-success">Scheduled</b>';
										else if(in_array($newChallenge->status, $challengeFailedStats)) $challengeStatus = '<b class="response-status-error">Failed</b>';
										
										$fieldHtml .= '<tr>';	
											$fieldHtml .= '<td style="width:3%;">'.(isset($newChallenge->challenge_id) ? $newChallenge->challenge_id : "").'</td>';
											$fieldHtml .= '<td style="width:37%;">';
												$fieldHtml .= '<b class="main-course-challenge">Course:</b> '.((isset($newChallenge->course_id) && !empty($newChallenge->course_id)) ? get_the_title($newChallenge->course_id) : "");
												$fieldHtml .= '<br><b class="main-course-challenge">Challenge:</b> '.((isset($newChallenge->lesson_id) && !empty($newChallenge->lesson_id)) ? get_the_title($newChallenge->lesson_id) : "");
											$fieldHtml .= '</td>';
											$fieldHtml .= '<td style="width:42%;">'.(isset($newChallenge->comments) ? $newChallenge->comments : "").'</td>';
											$fieldHtml .= '<td style="width:7%;">';
												$fieldHtml .= $challengeStatus;
												/* $fieldHtml .= '<a href="#" id="start-challenge-link" class="start-challenge-link button button-primary" userID="'.$userObj->ID.'" lessonID="'.$newChallenge->lesson_id.'">Retake Challenge</a>'; */
											$fieldHtml .= '</td>';
											$fieldHtml .= '<td style="width:11%;">'.(isset($newChallenge->start_date) ? $newChallenge->start_date : "").'</td>';										
										$fieldHtml .= '</tr>';
									}
								}
								else $fieldHtml .= '<tr><th class="text-align-center" colspan=5>No Challenge Found!</th></tr>';	
							$fieldHtml .= '</tbody>';
						$fieldHtml .= '</table>';
					$fieldHtml .= '</div>';
				$fieldHtml .= '</td>';
			$fieldHtml .= '</tr>';	
		}	
								
        $fieldHtml .= '<tr>';
            $fieldHtml .= '<th>';
                $fieldHtml .= '<label for="customer_id">Customer ID</label>';
			$fieldHtml .= '</th>';
			$fieldHtml .= '<td><input type="text" name="customer_id" id="customer_id" value="'.esc_attr(get_user_meta($userObj->ID, 'customer_id', true)).'" class="regular-text" /></td>';
        $fieldHtml .= '</tr>';
			
        $fieldHtml .= '<tr>';
            $fieldHtml .= '<th>';
                $fieldHtml .= '<label for="secondaryEmail">Secondary Email</label>';
			$fieldHtml .= '</th>';
            $fieldHtml .= '<td>';
                $fieldHtml .= '<input type="text" name="secondaryEmail" id="secondaryEmail" value="'.esc_attr(get_user_meta($userObj->ID, '_secondartEmail', true)).'" class="regular-text" />';
            $fieldHtml .= '</td>';
        $fieldHtml .= '</tr>';
		
    $fieldHtml .= '</table>';
	echo $fieldHtml;
}

function getTotalEventsByUsers($dbObj, $userID){	
	return $dbObj->get_var("
		SELECT 
			COUNT(ID) totalEvents
		FROM 
			".$dbObj->prefix."zoom_event_attendees_details
		WHERE
			user_id = ".$userID." AND
			created_at LIKE '%".date("Y-m-d")."%'
	");
}

add_filter('woocommerce_currency_symbol', 'updateCurrencySymbolAgainstProductsFunc', 10, 2);
function updateCurrencySymbolAgainstProductsFunc($currencySymbol, $currency){
	$currencyType = "USD";
	if(
		is_singular("tribe_events") ||
		is_post_type_archive("tribe_events")
	){
		$ticketID = 0;
		$tickets = TribeEventsTickets::get_event_tickets(get_the_ID());
		if(!empty($tickets)){
			foreach($tickets as $ticket){
				$ticketID = $ticket->ID;
			}
			
			if($ticketID) $currencyType = get_post_meta($ticketID, "_alg_wc_cpp_currency", true);
		}
	}
	
	return ($currencyType == "ABC") ? "SC" : $currencySymbol;
}

function customPreGetPostsQueryFunc($query){
    $taxQuery = (array) $query->get( 'tax_query' );
    $taxQuery[] = [
		'taxonomy' => 'product_cat',
		'field' => 'slug',
		'terms' => [
			'sales-packages', 
			'subscriptions', 
			'manual-subscription', 
			'street-cred-subscription', 
			'manual-custom-subscription', 
			'not-for-corner-market', 
			'mainly-challenges', 
			'online-rally', 
			'street-cred', 
			'challenges',
			'krewe'
		],
		'operator' => 'NOT IN'
    ];

    $query->set('tax_query', $taxQuery);
}

add_action('woocommerce_product_query', 'customPreGetPostsQueryFunc'); 

add_action('woocommerce_account_content', 'accountDashboardMessageForDeactiveUsersFunc'); 
function accountDashboardMessageForDeactiveUsersFunc(){
	$getSubscriptions = getSubscriptionsByUserIDFunc();
	
	if(!empty($getSubscriptions)){		
		$membershipStatus = getSubscriptionMemebershipActiveStatusFunc();

		if(
			isset($membershipStatus[0]) &&
			isset($membershipStatus[1]) &&
			isset($membershipStatus[2]) &&
			!$membershipStatus[0]
		){
			$subscriptionID = get_post_meta($membershipStatus[1], "_subscription_id", true);		
			$membershipTitle = ($membershipStatus[2]) ? ' <b>('.get_the_title($membershipStatus[2]).')</b> ' : '';
			
			$errorHtml = '<div class="woocommerce-error"><div class="error-messages">Your subscription has expired'.$membershipTitle.'. Please <span class="totaccess-subscription-url"></span> here to reactivate.</div></div>';			
			
			echo '
			<script type="text/javascript">
				jQuery(document).ready(function(){
					var subscriptionLink = "'.$subscriptionID.'";
					subscriptionLink = (subscriptionLink == "") ? jQuery(".woocommerce-MyAccount-navigation-link.woocommerce-MyAccount-navigation-link--subscriptions a").attr("href") : "'.home_url("/my-account/view-subscription/").'"+subscriptionLink;
					subscriptionLink = (jQuery(".subscription_details .button.resubscribe.woocommerce-button").length > 0) ? jQuery(".subscription_details .button.resubscribe.woocommerce-button").attr("href") : subscriptionLink;
					jQuery(".woocommerce-MyAccount-content").prepend(\''.$errorHtml.'\');
					jQuery(".totaccess-subscription-url").html(\' <a href="\'+subscriptionLink+\'">Click here</a>\');
				});
			</script>
			';
		}			
	}
}

add_filter('wcs_view_subscription_actions', 'removeSubscriptionsActionButtonFunc', 100, 2);
function removeSubscriptionsActionButtonFunc($actions, $subscription){	
	/* if(isset($actions['cancel'])) unset($actions['cancel']); */
	if(isset($actions['suspend'])) unset($actions['suspend']);
	if(isset($actions['on-hold'])) unset($actions['on-hold']);
	
	$notAllowedProducts = [
		/* Infinity Challenge  Products */
		2, 3,
		/* Growth Challenge Products */
		6, 7 
	];	
	
	$subscriptionID = $subscription->get_id();
	$subscriptionStatus = $subscription->get_status();
	$dateDifference = getUserSubscriptionResubscribeStatusFunc(getSubscriptionsByUserIDFunc());
	
	$nextPaymentDate = get_post_meta($subscriptionID, '_schedule_next_payment', true);
	
	if(
		isset($actions['reactivate']) &&
		$subscriptionStatus != 'active'
	){
		$reactiveDateDifference = getSubscriptionCancelDateDifferenceFunc($subscription, $nextPaymentDate);
		if($reactiveDateDifference >= 0) unset($actions['reactivate']);
	}	

	if(
		$dateDifference > 60 &&
		isset($actions['resubscribe'])
	){	
		$purchaseURL = add_query_arg([
			'resubscribe' => $subscriptionID,
			'_wpnonce' => wp_create_nonce(),
			'returning-customer' => 1
		], home_url('/my-account'));
		
		$actions['resubscribe'] = [
			'url' => ((isset($actions['resubscribe']['url']) && !empty($actions['resubscribe']['url'])) ? $actions['resubscribe']['url'].'&returning-customer=1' : $purchaseURL),
			'name' => ((isset($actions['resubscribe']['name']) && !empty($actions['resubscribe']['name'])) ? $actions['resubscribe']['name'] : 'Resubscribe'),
			'block_ui' => ((isset($actions['resubscribe']['block_ui']) && !empty($actions['resubscribe']['block_ui'])) ? $actions['resubscribe']['block_ui'] : 1)
		];
	}
	
	$subscriptionProducts = $subscription->get_items();
	
	foreach($subscriptionProducts as $subscriptionProduct){
		if(!empty($subscriptionProduct)){
			$subscriptionData = $subscriptionProduct->get_data();
			
			if(
				!empty($subscriptionData) &&
				isset($subscriptionData['product_id']) &&
				in_array($subscriptionData['product_id'], $notAllowedProducts)
			){
				$actions = [];
				break;
			}
		}
	}
	
	return $actions;
}

add_filter('woocommerce_my_account_my_orders_actions', 'removeSubscriptionsRelatedOrdersActionButtonFunc', 100, 2);
function removeSubscriptionsRelatedOrdersActionButtonFunc($actions, $order){
	if(isset($actions['cancel'])) unset($actions['cancel']);
	if(isset($actions['suspend'])) unset($actions['suspend']);
	if(isset($actions['on-hold'])) unset($actions['on-hold']);	
	
	$dateDifference = getUserSubscriptionResubscribeStatusFunc(getSubscriptionsByUserIDFunc());
	$subscriptionObj = wcs_get_subscriptions_for_order($order->get_id(), ['order_type' => 'any']);

	if(
		$dateDifference > 60 &&
		isset($actions['pay']) &&
		!empty($subscriptionObj)
	){	
		foreach($subscriptionObj as $subscriptionID => $subscriptionData){
			if($subscriptionID){
				$actions['pay']['url'] = $actions['pay']['url'].'&resubscribe='.$subscriptionID.'&returning-customer=1';
				break;
			}
		}
	}

	return $actions;
}

add_filter('wc_memberships_members_area_my-memberships_actions', 'removeMembershipsActionButtonFunc', 100, 2);
add_filter('wc_memberships_members_area_my-membership-content_actions', 'removeMembershipsActionButtonFunc', 100, 2);
function removeMembershipsActionButtonFunc($actions, $membership){
	if(isset($actions['cancel'])) unset($actions['cancel']);
	if(isset($actions['suspend'])) unset($actions['suspend']);
	if(isset($actions['on-hold'])) unset($actions['on-hold']);
	
	return $actions;
}

add_filter('woocommerce_account_menu_items', 'addRemoveMyAccountLinksFunc');
function addRemoveMyAccountLinksFunc($menuLinks){
	
	if(!isset($menuLinks['payment-methods'])){
		$menuLinks['payment-methods'] = 'Payment methods';
	}
	
	return $menuLinks;
}

add_filter('woocommerce_email_recipient_new_order', 'sendingConditionalRecipientNewOrderEmailFunc', 15, 2);
function sendingConditionalRecipientNewOrderEmailFunc($recipient, $orderObj){
	$isSwag = 0;
	
	if(!empty($orderObj)){		
		foreach($orderObj->get_items() as $itemID => $itemObj){
			$productObj = $itemObj->get_data();
			if(
				isset($productObj['product_id']) &&
				$productObj['product_id']
			){			
				$productCategories = get_the_terms($productObj['product_id'], "product_cat");
				if(!empty($productCategories)){
					foreach($productCategories as $productCategory){
						if($productCategory->slug == "swag"){
							$isSwag = 1;
							break;
						}
					}
				}
			}
		}
		
		if($isSwag) $recipient .= ', kristi@traderonthestreet.com';
	}

    return $recipient;
} 

function addPhoneNumberFilterFunc($which){
    $button = key( array_filter( $_GET, function($v) { return __( 'Filter Users' ) === $v; } ) );
    $section = $_GET[ 'user_phone_number'.$button] ?? -1;

    $inputBox =  '&nbsp;&nbsp;<input type="text" placeholder="Filter By Phone Number" value="'.(isset($_GET['user_phone_number_'.$which]) ? $_GET['user_phone_number_'.$which] : "").'" name="user_phone_number_'.$which.'" id="user_phone_number" />';
    $inputBox .=  '&nbsp;&nbsp;<input type="text" placeholder="Filter By Last Name" value="'.(isset($_GET['user_lastname_'.$which]) ? $_GET['user_lastname_'.$which] : "").'" name="user_lastname_'.$which.'" id="user_lastname" />';
    $inputBox .=  '&nbsp;&nbsp;<input type="text" placeholder="Filter By Email" value="'.(isset($_GET['user_email_'.$which]) ? $_GET['user_email_'.$which] : "").'" name="user_email_'.$which.'" id="user_email" />';
	$inputBox .= '&nbsp;&nbsp;<input type="text" placeholder="Filter By  ID" value="'.(isset($_GET['user_'.$which]) ? $_GET['user_'.$which] : "").'" name="user_'.$which.'" id="user_id" />&nbsp;&nbsp;';

	echo sprintf($inputBox, $which);
    submit_button(__( 'Filter Users' ), null, $which, false);
}

add_action('restrict_manage_users', 'addPhoneNumberFilterFunc');

function filterUsersByPhoneNumberFunc($query){
    global $pagenow, $wpdb;
	
    if(
		is_admin() && 
		'users.php' == $pagenow
	){
		$button = key(array_filter($_GET, function($v){ return __( 'Filter Users' ) === $v; }));
		
        if(
			isset($_GET['user_phone_number_'.$button]) &&
			!empty($_GET['user_phone_number_'.$button])
		){
            $metaQuery[] = [
				'key' => 'billing_phone',
				'value' => $_GET['user_phone_number_'.$button], 
				'compare' => 'LIKE'
			];
			
            $query->set('meta_key', 'billing_phone');
            $query->set('meta_query', $metaQuery);
        }        
		
		if(
			isset($_GET['user_lastname_'.$button]) &&
			!empty($_GET['user_lastname_'.$button])
		){
            $metaQuery[] = [
				'key' => 'last_name',
				'value' => $_GET['user_lastname_'.$button], 
				'compare' => 'LIKE'
			];
			
            $query->set('meta_key', 'last_name');
            $query->set('meta_query', $metaQuery);
        }
		
		if(
			isset($_GET['user_email_'.$button]) &&
			!empty($_GET['user_email_'.$button])
		){
			$usersResult = $wpdb->get_results("SELECT ID FROM ".$wpdb->users." WHERE user_email LIKE '%".$_GET['user_email_'.$button]."%'");

			if(!empty($usersResult)){
				$usersID = [];
				foreach($usersResult as $userResult){
					if(isset($userResult->ID)) $usersID[] = $userResult->ID;
				}
				
				$query->set('include', $usersID);
			}
			else{				
				$metaQuery[] = [
					'key' => '_secondartEmail',
					'value' => $_GET['user_email_'.$button], 
					'compare' => 'LIKE'
				];
				
				$query->set('meta_key', '_secondartEmail');
				$query->set('meta_query', $metaQuery);
			}
		}
		
		if(
			isset($_GET['user_'.$button]) &&
			!empty($_GET['user_'.$button])
		){
			$metaQuery[] = [
				'key' => 'customer_id',
				'value' => $_GET['user_'.$button], 
				'compare' => 'LIKE'
			];
			
			$query->set('meta_key', 'customer_id');
			$query->set('meta_query', $metaQuery);
		}			
    }
}

add_filter('pre_get_users', 'filterUsersByPhoneNumberFunc');

/* add_action('woocommerce_order_partially_refunded', 'woocommerceSteetCredsOrderRefundedFunc', 10, 2); */

function woocommerceSteetCredsOrderRefundedFunc($orderID, $refundID){
	$orderObj = wc_get_order($orderID);
	$currencyCode = $orderObj->get_currency();
	$customerID = $orderObj->get_customer_id();
	
	if(
		isset($_POST['refund_amount']) &&
		$currencyCode == "ABC" &&
		!empty($customerID)
	){
		global $wpdb;
		
		$refundLog = [
			'title' => sprintf(__('%s Street Creds Awarded For The Order #%s Refund', 'gamipress-wc-points-gateway'), $_POST['refund_amount'], $orderID),
			'user_id' => $customerID,
			'post_id' => $orderID,
			'post_type' => 'points-type',
			'points' => $_POST['refund_amount'],
			'points_type' => 'street-cred',
			'date' => date('Y-m-d H:i:s', current_time('timestamp')),		
		];
		
		addActivityToUserTimelineFunc($refundLog);
		$userEarningID = $wpdb->insert($wpdb->prefix.'gamipress_user_earnings', $refundLog);
		do_action('gamipress_insert_user_earning', $userEarningID, $refundLog, [], $customerID);
	}
}

function heartbeatInternalSettingsFunc($settings){
	$settings['interval'] = 80;
    return $settings;
}
add_filter('heartbeat_settings', 'heartbeatInternalSettingsFunc');

function addProductExtraDataMetaboxFunc(){
    add_meta_box('product-extra-meta-box', 'Products Extra Data', 'showProductExtraDataMetaboxFunc', 'product', 'normal', 'high');
}
add_action('add_meta_boxes', 'addProductExtraDataMetaboxFunc');
add_action('save_post', 'saveProductExtraDataMetaboxFunc');

function showProductExtraDataMetaboxFunc($postObj){
	global $productFields;
	
	echo addExtraMetaFieldsToMetaBoxFunc($productFields, $postObj);
}

function saveProductExtraDataMetaboxFunc($productID){
	global $productFields;
	saveExtraMetaFieldsToPostMetaFunc($productFields, $productID, 'product');	
}

function addExtraMetaFieldsToMetaBoxFunc($metaFields, $postObj){
	$fieldHtml = '';
	$fieldHtml .= '<div class="additional-metabox-main-wrapper">';
		$fieldHtml .= '<table class="additional-metabox-wrapper" style="width:100%;">';
		if(!empty($metaFields)){
			foreach($metaFields as $metaField){
				$value = get_post_meta($postObj->ID, $metaField['name'], true);
				
				$widthType = (!in_array($metaField['type'], ["checkbox", "radio"])) ? 'width:100%;' : '';
				$checked = (in_array($metaField['type'], ["checkbox", "radio"]) && $value) ? 'checked="checked"' : "";
				$value = (in_array($metaField['type'], ["checkbox", "radio"]) && !$value) ? 1 : $value;				

 				$fieldHtml .= '<tr>';
					if($metaField['type'] == "section"){
						$fieldHtml .= '<td width="100%" colspan="2" align="center"><h3>'.$metaField['label'].'</h3></td>';
					}
					else{						
						$fieldHtml .= '<td width="20%"><strong>'.$metaField['label'].'</strong></td>';
						$fieldHtml .= '<td width="80%">';
							if($metaField['type'] == "select"){
								$fieldHtml .= '<select name="'.$metaField['name'].'" id="'.$metaField['name'].'" style="'.$widthType.'">';	
									$fieldHtml .= '<option value="">Select '.$metaField['label'].'</option>';
									if(
										isset($metaField['options']) &&
										!empty($metaField['options'])
									){
										foreach($metaField['options'] as $option){
											$selected = ($option == $value) ? 'selected="selected"' : '';
											$fieldHtml .= '<option value="'.$option.'" '.$selected.'>'.ucfirst(str_replace('_', ' ', $option)).'</option>';
										}
									}
								$fieldHtml .= '</select>';
							}
							else if($metaField['type'] == "textarea"){
								$fieldHtml .= '<textarea name="'.$metaField['name'].'" id="'.$metaField['name'].'" style="'.$widthType.'min-height: 200px;resize: none;">'.$value.'</textarea>';
							}
							else{								
								$fieldHtml .= '<input type="'.$metaField['type'].'" name="'.$metaField['name'].'" id="'.$metaField['name'].'" value="'.$value.'" style="'.$widthType.'" '.$checked.' />';
							}
							$fieldHtml .= '<small><em>'.(isset($metaField['description']) ? $metaField['description'] : "").'</em></small>';
						$fieldHtml .= '</td>';
					}
 				$fieldHtml .= '</tr>';
			}
		}
		$fieldHtml .= '</table>';
	$fieldHtml .= '</div>';
	
	return $fieldHtml;	
}

function saveExtraMetaFieldsToPostMetaFunc($metaFields, $postID, $postType){
	if(
		$metaFields &&
		isset($_POST['post_type']) &&
		$_POST['post_type'] == $postType
	){
		if(!current_user_can("edit_post", $postID)) return;

		foreach($metaFields as $metaField){
			if(isset($metaField['name'])) update_post_meta($postID, $metaField['name'], (isset($_POST[$metaField['name']]) ? $_POST[$metaField['name']] : ""));
		}
	}	
}

add_action('pre_get_posts', 'homePageCoursesFunc');
function homePageCoursesFunc($query){	
	if(
		isset($query->query['post_type']) &&
		$query->query['post_type'] == "sfwd-courses"
	){
		$objectID = get_queried_object_id();
		
		if(
			$objectID == 4867 ||
			is_post_type_archive("sfwd-courses")
		){			
			$taxQuery = [
				[
					'taxonomy' => 'ld_course_tag',
					'field' => 'id',
					'terms' => [169],
					'operator'=> 'IN'
				]
			];		
			
			$query->set("tax_query", $taxQuery);
		}
		
		if(
			$objectID == 108305 &&
			is_user_logged_in()
		){
			$courseCategory = '';
			$userID = get_current_user_id();
			$orders = getUserPurchasedOrdersByIdFunc($userID, ' AND itemMeta.meta_value IN(109204, 109207, 109209, 109212)');
			
			if(!empty($orders)){
				foreach($orders as $order){
					if(
						isset($order->productID) &&
						!empty($order->productID)
					){
						if($order->productID == 109204) $courseCategory = 232;
						else if($order->productID == 109207) $courseCategory = 233;
						else if($order->productID == 109209) $courseCategory = 230;
						else if($order->productID == 109212) $courseCategory = 231;
						
						if($courseCategory) break;
					}
				}
			}
			
			if($courseCategory){
				$taxQuery = [
					[
						'taxonomy' => 'ld_course_category',
						'field' => 'id',
						'terms' => [$courseCategory],
						'operator'=> 'IN'
					]
				];		
				
				$query->set("tax_query", $taxQuery);				
			}
		}
	}
}

add_action('woocommerce_subscription_renewal_payment_complete', 'subscriptionRenewalPaymentCompleteFunc', 10, 2);
function subscriptionRenewalPaymentCompleteFunc($subscriptionObj, $orderObj){	
	$orderObj->update_status('completed');
}

add_filter('learndash_lesson_row_atts', 'learndashAdditionLessonAttsFunc', 10, 2);
function learndashAdditionLessonAttsFunc($attributes, $lessonID){
	$tooltip = get_post_meta($lessonID, "lesson_tooltip_help_text", true);
	$additionalAttributes = ($tooltip) ? 'data-ld-tooltip="'.$tooltip.'"' : "";
	$attributes .= $additionalAttributes;

	return $attributes;
}

add_action("save_post_shop_order", "orderDataMhDashboardPaymentTableFunc", 9999, 3);
add_action("save_post_shop_subscription", "subscriptionDataMhDashboardPaymentTableFunc", 9999, 5);
add_action("woocommerce_subscription_payment_failed", "subscriptionDataMhDashboardPaymentStatusFailedTableFunc", 9999, 1);
add_action("woocommerce_subscription_status_updated", "subscriptionPendingCancellationToCancelStatusFunc", 9999, 3);

function subscriptionPendingCancellationToCancelStatusFunc($subscriptionObj, $oldStatus, $newStatus){
	$comparisonStatus = ['cancelled', 'pending-cancel', 'expired'];

	if(!empty($subscriptionObj)){
		$subscriptionData = $subscriptionObj->get_data();

		if(
			!empty($subscriptionData) && 
			isset($subscriptionData['id']) &&
			isset($subscriptionData['parent_id'])
		){
			$isResubscribeSub = get_post_meta($subscriptionData['parent_id'], '_subscription_resubscribe', true);
			
			if(
				(
					$oldStatus == "cancelled" &&
					$newStatus == "pending-cancel" 
				) ||
				(
					in_array($oldStatus, $comparisonStatus) &&
					in_array($newStatus, $comparisonStatus)
				)
			){		
				update_post_meta($subscriptionData['id'], '_called_from_'.$newStatus.'_'.date('Y-m-d-H-i-s'), 'woocommerce_subscription_status_updated');
				updateMhDashboardPaymentTableFunc($subscriptionData['parent_id'], 1, "shop_subscription", ["", 0, 1], "", $subscriptionData);
			}
			else if($isResubscribeSub){
				$newStatus = isset($subscriptionData['status']) ? $subscriptionData['status'] : $newStatus;
				update_post_meta($subscriptionData['id'], '_called_from_is_resubscribe_'.$newStatus.'_'.date('Y-m-d-H-i-s'), 'woocommerce_subscription_status_updated');
				updateMhDashboardPaymentTableFunc($subscriptionData['parent_id'], 1, "shop_subscription", [], $newStatus, $subscriptionData);
			}
			else if(
				(
					(
						$oldStatus == "on-hold" &&
						$newStatus == "active" 
					) ||
					(
						$newStatus == "active"
					)
				) &&
				!isset($_POST['post_type'])
			){
				$keyPrefix = '_called_from_is_completed_';
				
				if(
					isset($subscriptionData['status']) && 
					isset($subscriptionData['requires_manual_renewal']) && 
					$subscriptionData['requires_manual_renewal']
				){
					$keyPrefix = '_called_from_is_manual_renewal_';
					$newStatus = (isset($subscriptionData['total']) && $subscriptionData['total'] > 0) ? $subscriptionData['status'] : $newStatus;
				}
				update_post_meta($subscriptionData['id'], $keyPrefix.$newStatus.'_'.date('Y-m-d-H-i-s'), 'woocommerce_subscription_status_updated');
				updateMhDashboardPaymentTableFunc($subscriptionData['parent_id'], 1, "shop_subscription", [], $newStatus, $subscriptionData);
			}				
		}
	}
}

add_action("woocommerce_order_action_wcs_retry_renewal_payment", "subscriptionRetryRenewaPaymentlStatusFunc", 999, 1);

function subscriptionRetryRenewaPaymentlStatusFunc($orderObj){
	if(!empty($orderObj)){
		$orderData = $orderObj->get_data();
		
		if(
			isset($orderData['id']) &&
			!empty($orderData['id']) &&		
			isset($orderData['status'])
		){
			update_post_meta($orderData['id'], '_called_from_'.$orderData['status'].'_'.date('Y-m-d-H-i-s'), 'woocommerce_order_action_wcs_retry_renewal_payment');
			updateMhDashboardPaymentTableFunc($orderData['id'], 1, "shop_subscription");
		}
	}
}

function orderDataMhDashboardPaymentTableFunc($postID, $postObj, $update){
	if(
		(
			isset($_POST['post_type']) &&
			$_POST['post_type'] == 'shop_order'
		) ||
		is_checkout()
	){		
		$isPaymentTable = 0;
		$postStatus = isset($postObj->post_status) ? $postObj->post_status : '';
		$isRenewalOrder = get_post_meta($postID, '_subscription_renewal', true);
		
		if(
			$isRenewalOrder || 
			(
				isset($_POST['post_type']) && 
				$_POST['post_type'] == 'shop_order'
			)
		){
			$isPaymentTable = 1;	
			update_post_meta($postID, '_called_from_'.$postStatus.'_renewal_order_'.date('Y-m-d-H-i-s'), 'save_post_shop_order');
		}
		else{			
			$isPaymentTable = 1;
			update_post_meta($postID, '_called_from_'.$postStatus.'_'.date('Y-m-d-H-i-s'), 'save_post_shop_order');
		}	
		
		if($isPaymentTable) orderSubscriptionDataMhDashboardPaymentTableFunc($postID, $postObj, $update, $postStatus);
	}
}

function subscriptionDataMhDashboardPaymentStatusFailedTableFunc($subscriptionObj){
	subscriptionDataMhDashboardPaymentStatusFailedOrCompletedTableFunc($subscriptionObj, 'woocommerce_subscription_payment_failed');
}

function subscriptionDataMhDashboardPaymentStatusFailedOrCompletedTableFunc($subscriptionObj, $requestType){
	if(!empty($subscriptionObj)){		
		$subscriptionData = $subscriptionObj->get_data();
		
		if(
			!empty($subscriptionData) && 
			isset($subscriptionData['id']) &&
			isset($subscriptionData['parent_id'])
		){
			$subscriptionData['post_type'] = 'shop_subscription';
			$subscriptionData['post_status'] = isset($subscriptionData['status']) ? $subscriptionData['status'] : 'on-hold';
			$subscriptionData['post_parent'] = $subscriptionData['parent_id'];
			subscriptionDataMhDashboardPaymentTableFunc($subscriptionData['id'], (object) $subscriptionData, 1, $requestType, 1);
		}
	}
}

function subscriptionDataMhDashboardPaymentTableFunc($postID, $postObj, $update, $defaultLog='save_post_shop_subscription', $isManual=0){
	if(
		(
			isset($_POST['post_type']) &&
			$_POST['post_type'] == 'shop_subscription'
		) ||
		(
			$isManual ||
			is_checkout()
		)
	){	
		$currentDate = date('Y-m-d-H-i-s');
		$isResubscribeSub = get_post_meta($postID, '_subscription_resubscribe', true);
		if(isset($_POST['isByAdmin'])) update_post_meta($postID, '_updated_from_admin_dashboard', $currentDate);
			
		if(!$isResubscribeSub){
			$postStatus = isset($postObj->post_status) ? $postObj->post_status : '';
			update_post_meta($postID, '_called_from_'.$postStatus.'_'.$currentDate, $defaultLog);
			orderSubscriptionDataMhDashboardPaymentTableFunc($postID, $postObj, $update, [], $postStatus, $postObj);
		}
		
		if(isset($_POST['_is_60_days_exempt_status'])){
			update_post_meta($postID, '_is_60_days_exempt', (isset($_POST['_is_60_days_exempt']) ? 1 : 0));
		}
	}	
}

function orderSubscriptionDataMhDashboardPaymentTableFunc($postID, $postObj, $update, $postStatus){
	if(isset($_POST['action']) && $_POST['action'] == "create-assign-packages-manually"){}
	else{
		$postType = isset($postObj->post_type) ? $postObj->post_type : "shop_order";
		$orderID = (isset($postObj->post_parent) && $postObj->post_parent && $postType == "shop_subscription") ? $postObj->post_parent : $postID;
		updateMhDashboardPaymentTableFunc($orderID, $update, $postType, [], $postStatus);
	}
}

add_filter('wc_memberships_message_products_merge_tag_replacement', 'woocommerceMembershipCustomRestrictionMessageFunc', 10, 4);

function woocommerceMembershipCustomRestrictionMessageFunc($productsMergeTag, $products, $message, $args){
	return ' related subscription or please contact support. <a href="'.home_url("/contact-us").'">contact us</a>';
}

function updateMembershipSubscriptionOrderStatusByIDs($customerID, $subscriptionID, $orderID, $note=''){
	global $wpdb;
	$membershipID = ($subscriptionID) ? $wpdb->get_var("SELECT post_id FROM ".$wpdb->postmeta." WHERE meta_key = '_subscription_id' AND meta_value = '".$subscriptionID."'") : 0;
	
	if($membershipID){
		$membershipPlanID = $wpdb->get_var("SELECT post_parent FROM ".$wpdb->posts." WHERE ID = ".$membershipID);
		wp_update_post(['ID' => $membershipID, 'post_status' => "wcm-active"]);
		
		if($customerID){											
			$userMembership = wc_memberships_get_user_membership($customerID, $membershipPlanID);
			$userMembership->add_note($note);
		}
	}
	
	if(
		isset($orderID) &&
		!empty($orderID)
	){
		$orderObj = wc_get_order($orderID);
		if(isset($orderObj)) $orderObj->update_status('completed', "", true); 
		$orderObj->add_order_note($note);
	}									
	
	if(
		isset($subscriptionID) &&
		!empty($subscriptionID)
	){
		$subscriptionObj = wcs_get_subscription($subscriptionID);
		if(isset($subscriptionObj)) $subscriptionObj->update_status('active', "", true);
		$subscriptionObj->add_order_note($note);	
	}			
}

add_filter('woocommerce_order_status_processing', 'woocommerceSubscriptionAfterCreateRenewalOrderFunc');
function woocommerceSubscriptionAfterCreateRenewalOrderFunc($orderID){
	if($orderID){		
		$orderObj = new WC_Order($orderID);
		$orderObj->update_status('completed');
		
		$isRenewalOrder = get_post_meta($orderID, '_subscription_renewal', true);
		$orderNote = ($isRenewalOrder) ? 'Renewal order processed by user itself (Custom Note)' : 'Order processed by user itself (Custom Note)';
		$orderObj->add_order_note(__($orderNote));
		
		$subscriptionsObjs = wcs_get_subscriptions_for_order($orderID, ['order_type' => 'any']);
		
		if(!empty($subscriptionsObjs)){			
			foreach($subscriptionsObjs as $subscriptionsObj){
				$subscriptionsStatus = $subscriptionsObj->get_status();	
				
				if($subscriptionsStatus == "on-hold"){
					$subscriptionsObj->update_status('active');
					$subscriptionsObj->add_order_note(__('Subscription processed by user itself (Custom Note)'));			
				}
			}	
		}
	}
}

add_filter('woocommerce_order_status_failed', 'woocommerceOrderFailedAfterCreateRenewalOrderFunc');
function woocommerceOrderFailedAfterCreateRenewalOrderFunc($orderID){
	if($orderID){		
		$paymentMethod = get_post_meta($orderID, '_payment_method', true);
		
		if($paymentMethod == 'stripe'){			
			$orderPaymentDetails = '';
			$orderPaymentDetails .= '<strong>Stripe Transaction Details Before Failed: </strong>';
			$orderPaymentDetails .= '<br><strong>Stripe Customer ID: </strong>'.get_post_meta($orderID, '_stripe_customer_id', true);
			$orderPaymentDetails .= '<br><strong>Stripe Source ID: </strong>'.get_post_meta($orderID, '_stripe_source_id', true);
			$orderPaymentDetails .= '<br><strong>Stripe Transaction ID: </strong>'.get_post_meta($orderID, '_transaction_id', true);
			$orderPaymentDetails .= '<br><strong>Stripe Intent ID: </strong>'.get_post_meta($orderID, '_stripe_intent_id', true);
			
			$orderObj = new WC_Order($orderID);
			$orderObj->add_order_note(__($orderPaymentDetails));
			update_post_meta($orderID, '_stripe_intent_id', '');
		}
	}		
}

add_filter('woocommerce_order_status_completed', 'woocommerceOrderCompletedAfterCreateOrderFunc');
function woocommerceOrderCompletedAfterCreateOrderFunc($orderID){
	$tradingAccountsIDs = get_post_meta($orderID, '_trading_accounts_ids', true);
	$isInvestorProfileProduct = get_post_meta($orderID, '_investor_profile_product', true);
	
	if(!empty($tradingAccountsIDs)){
		foreach($tradingAccountsIDs as $tradingAccountRequestType => $tradingAccountIDs){
			$tradingAccountRequestType = explode("||", $tradingAccountRequestType);
			$tradingAccountRequestProduct = isset($tradingAccountRequestType[1]) ? $tradingAccountRequestType[1] : 0;
			$tradingAccountRequestType = isset($tradingAccountRequestType[0]) ? $tradingAccountRequestType[0] : 0;
			
			if(!empty($tradingAccountIDs)){						
				foreach($tradingAccountIDs as $tradingAccountID){
					if(
						$tradingAccountID &&
						!empty($tradingAccountRequestType)
					){
						update_post_meta($orderID, '_trading_account_request_type_'.$tradingAccountID.'_time', date("Y-m-d H:i:s"));
						userTradingAccountResetUnlockFunc($tradingAccountID, $tradingAccountRequestType, $orderID);
						sleep(4);
					}					
				}
			}
		}
	}
	
	if($isInvestorProfileProduct){
		global $wpdb, $convertKitApiURL, $convertKitFinalTag, $convertKitApiSecretKey;
		$userEmail = get_post_meta($orderID, '_billing_email', true);
		
		if(!empty($userEmail)){
			$currentDate = date('Y-m-d H:i:s');
			
			$userID = get_post_meta($orderID, '_customer_user', true);
			$getLeadDetails = $wpdb->get_row('SELECT * FROM '.$wpdb->prefix.'investor_profile_result WHERE user_email = "'.$userEmail.'" ORDER BY ID DESC');
			$assignedTags = isset($getLeadDetails->assigned_tags) ? maybe_unserialize($getLeadDetails->assigned_tags) : [];
			$subscriberID = isset($getLeadDetails->kit_subscriber_id) ? $getLeadDetails->kit_subscriber_id : 0;

			if(
				$subscriberID &&
				$getLeadDetails->ID
			){
				array_push($assignedTags, $convertKitFinalTag);
				$apiURL = $convertKitApiURL."/tags/".$convertKitFinalTag."/subscribe";
				
				$postFields = [
					'api_secret' => $convertKitApiSecretKey,
					'email' => $userEmail
				];
				
				$postFields = json_encode($postFields);
				$leadDetails = curlCall($apiURL, "POST", $postFields, ['Content-Type: application/json']);
				
				$investorProfileData = [
					'user_id' => $userID,
					'lead_details' => maybe_serialize($leadDetails),
					'assigned_tags' => maybe_serialize($assignedTags),
					'is_product_purchased' => 1,
					'updated_at' => $currentDate
				];	

				$wpdb->update($wpdb->prefix."investor_profile_result", $investorProfileData, ['ID' => $getLeadDetails->ID]);	
			}
		}
	}
}

add_filter('wc_stripe_save_to_subs_checked', '__return_true');
add_filter('wc_stripe_update_subs_payment_method_card_statuses', 'addingAdditionalPaymentMethodCardStatusFunc', 10, 1);
function addingAdditionalPaymentMethodCardStatusFunc($status){
	return ['active', 'on-hold', 'cancelled', 'pending-cancel'];
}

add_filter('woocommerce_return_to_shop_redirect', 'updateReturnShopURLFunc');
function updateReturnShopURLFunc(){
   return is_user_logged_in() ? home_url('/my-account') : home_url();
}

add_action("admin_init", function(){
	$userRoles = getCurrentUserRoles();
	
	if(in_array("marketing_helper", $userRoles)){
		$currentPage = currentPageURL();
		
		echo '
		<style>
			html{
				margin-top: 0px !important;
				padding-top: 0px !important;
			}
			#wpadminbar,
			#adminmenuwrap #adminmenu li{
				display: none !important;
			}			
			#adminmenuwrap #adminmenu li#menu-plugins,
			#adminmenuwrap #adminmenu li#menu-plugins ul,
			#adminmenuwrap #adminmenu li#toplevel_page_snippets,
			#adminmenuwrap #adminmenu li#toplevel_page_snippets ul{
				display: block !important;
			}
		</style>
		<script type="text/javascript">
			jQuery(document).ready(function(){
				jQuery("#wpadminbar").remove();
				jQuery("#adminmenuwrap #adminmenu li").each(function(){
					if(
						jQuery(this).attr("id") != "menu-plugins" &&
						jQuery(this).attr("id") != "toplevel_page_snippets"
					){
						jQuery(this).remove();	
					}
				});
			});
		</script>
		';
		
		$allowAccess = 0;
		$allowedPages = ["snippets", "facebook_pixel_options"];
		
		if(
			(
				isset($_GET['page']) &&
				in_array($_GET['page'], $allowedPages)
			) ||
			(
				strpos($currentPage, "plugins.php") !== false
			)
		){
			$allowAccess = 1;
		}
		
		if(!$allowAccess){
			wp_safe_redirect("/wp-admin/plugins.php");
			exit;
		}
	}
});

function addCacheControlHeadersFunc(){
	if(is_page('challenges')){
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: no-cache');
		header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
	}
}
add_action('send_headers', 'addCacheControlHeadersFunc');

add_filter('bp_core_render_message_content', function($message, $type){
	if(
		bp_is_user_settings_general() &&
		strpos($message, "No changes were made to your") !== false
	){
		return '<p>Your settings have been saved.</p>';
	}
	
    return $message;	
}, 10, 2);
/* End Custom Script */
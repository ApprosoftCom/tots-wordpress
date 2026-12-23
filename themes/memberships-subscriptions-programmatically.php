<?php
function setUserSubscriptionProgrammaticallyFunc($product, $userID, $startDate, $nextBillDate, $trialEnd, $endDate, $note='', $orderOnly=0, $postData=[], $isPaymentSourceObj=0, $paymentGateway='stripe'){
    /* First make sure all required functions and classes exist */
    if(
		!function_exists('wc_create_order') || 
		!function_exists('wcs_create_subscription') || 
		!class_exists('WC_Subscriptions_Product')
	){
        return false;
    }

if(isset($postData['mode']) && $postData['mode'] == 0){
}

	$paymentGateways = WC()->payment_gateways->payment_gateways();
	$address = getUserBillingShippingAddressFunc($userID);
	
	/* Start Script Iframe Widget */	
	$isWidget = (isset($postData['isWidget']) && $postData['isWidget']) ?  1 : 0;
	/* End Script Iframe Widget */

    $orderObj = wc_create_order(['customer_id' => $userID]);
	
    if(is_wp_error($orderObj)) return [0, 0];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
	$orderID = $orderObj->get_id();	
	$orderObj->set_date_created($startDate);

    $orderObj->set_address($address, 'billing');
    $orderObj->set_address($address, 'shipping');
    $orderObj->add_product($product, 1);
	
	$orderItems = $orderObj->get_items();
	$prices = getOrderSubscriptionPriceFunc($orderObj, $orderItems, $postData, $isWidget);

	$orderItem = array_key_first($orderItems);

	if(isset($prices['subscriptionPrice'])) $orderItems[$orderItem]->set_subtotal(($isPaymentSourceObj ? 0 : $prices['subscriptionPrice']));
	if(isset($prices['subscriptionTotalPrice'])) $orderItems[$orderItem]->set_total(($isPaymentSourceObj ? 0 : $prices['subscriptionTotalPrice']));
	
	$orderObj->calculate_totals();
	$orderObj->set_payment_method($paymentGateways[$paymentGateway]);
	
	if(
		isset($prices['subscriptionPrice']) && 
		$prices['subscriptionPrice'] == 0 &&
		isset($prices['subscriptionTotalPrice']) && 
		$prices['subscriptionTotalPrice'] == 0
	){
		update_post_meta($orderID, '_subscriptionOrderTotalPrice', 1);
	}
	
	$note = !empty($note) ? $note : __('Programmatically added order and subscription.');

	$subscriptionObj = [];
	if(!$orderOnly){	
		$subscriptionObj = wcs_create_subscription([
			'order_id' => $orderID,
			'status' => 'pending', /* Status should be initially set to pending to match how normal checkout process goes */
			'date_created' => date("Y-m-d H:i:s", strtotime("-10 minutes", strtotime($startDate))),
			'billing_period' => WC_Subscriptions_Product::get_period($product),
			'billing_interval' => WC_Subscriptions_Product::get_interval($product),
		]);
		
		if(is_wp_error($subscriptionObj)) return [0, $orderObj];

		/* Modeled after WC_Subscriptions_Cart::calculate_subscription_totals() */
		$subscriptionID = $subscriptionObj->get_id();	
		/* Add product to subscription */
		$subscriptionObj->add_product($product, 1);

/* 		$dates = [
			'trial_end' => WC_Subscriptions_Product::get_trial_expiration_date($product, $trialEnd),
			'next_payment' => WC_Subscriptions_Product::get_first_renewal_payment_date($product, $nextBillDate),
			'end' => WC_Subscriptions_Product::get_expiration_date($product, $endDate),
		]; */		
		$dates = [
			'trial_end' => $trialEnd,
			'next_payment' => $nextBillDate,
			'end' => "",
		];

		$subscriptionObj->set_payment_method($paymentGateways[$paymentGateway]);
		$subscriptionObj->update_dates($dates);
		$subscriptionObj->calculate_totals();	
		
		if(
			isset($_POST['instalmentOrderID']) &&
			isset($_POST['instalmentsSubscriptionID']) &&
			$_POST['instalmentOrderID'] &&
			$_POST['instalmentsSubscriptionID']
		){		
			$instalmentExtraMeta = [
				'_instalmentOrderID' => $_POST['instalmentOrderID'],
				'_instalmentsSubscriptionID' => $_POST['instalmentsSubscriptionID']
			];
			
			foreach($instalmentExtraMeta as $metaKey => $metaValue){
				update_post_meta($orderID, $metaKey, $metaValue);
				update_post_meta($subscriptionID, $metaKey, $metaValue);
			}
		}		
	}
	
	return [$subscriptionObj, $orderObj];    
}

function setUserSubscriptionInstalmentPlanProgrammaticallyFunc($userID, $startDate, $nextBillDate, $trialEnd, $endDate, $note='', $postData=[], $paymentGateway='stripe'){
    if(
		!function_exists('wc_create_order') || 
		!function_exists('wcs_create_subscription') || 
		!class_exists('WC_Subscriptions_Product')
	){
        return false;
    }
	
	if(
		isset($postData['customPackageType']) && 
		isset($postData['selectedPackage']) && 
		isset($postData['packagePrice']) && 
		isset($postData['packageDownpaymentPrice']) && 
		!$postData['customPackageType'] &&
		$postData['selectedPackage'] == "custom-package" && 
		!empty($postData['packagePrice']) && 
		!empty($postData['packageDownpaymentPrice'])
	){
		$billingPeriod = "month";
		$instalmentproductObj = wc_get_product(81651);
		$billingInterval = (isset($postData['customPackageNextBilling']) && $postData['customPackageNextBilling']) ? $postData['customPackageNextBilling'] : WC_Subscriptions_Product::get_interval($instalmentproductObj);
		$address = getUserBillingShippingAddressFunc($userID);
		$paymentGateways = WC()->payment_gateways->payment_gateways();

		$instalmentOrderObj = wc_create_order(['customer_id' => $userID]);
		
		$instalmentOrderID = $instalmentOrderObj->get_id();			
		$instalmentOrderObj->set_date_created($startDate);
		$instalmentOrderObj->set_address($address, 'billing');
		$instalmentOrderObj->set_address($address, 'shipping');
		$instalmentOrderObj->add_product($instalmentproductObj, 1);		
		
		$instalmentOrderItems = $instalmentOrderObj->get_items();
		$instalmentOrderItem = array_key_first($instalmentOrderItems);
		
		$instalmentOrderItems[$instalmentOrderItem]->set_subtotal($postData['packagePrice']);
		$instalmentOrderItems[$instalmentOrderItem]->set_total($postData['packagePrice']);	
		
		$instalmentOrderObj->calculate_totals();
		$instalmentOrderObj->set_payment_method($paymentGateways[$paymentGateway]);		
		
		$instalmentsSubscriptionObj = wcs_create_subscription([
			'order_id' => $instalmentOrderID,
			'status' => 'pending', /* Status should be initially set to pending to match how normal checkout process goes */
			'billing_period' => $billingPeriod,
			'billing_interval' => $billingInterval,
		]);
		
		$dates = [
			'trial_end' => $trialEnd,
			'next_payment' => $nextBillDate,
			'end' => $endDate,
		];	
		
		$instalmentsSubscriptionID = $instalmentsSubscriptionObj->get_id();	
		$instalmentsSubscriptionObj->add_product($instalmentproductObj, 1);
		
		$shippingItemObj = new WC_Order_Item_Shipping();
		$shippingItemObj->set_method_title("Flat rate");
		$shippingItemObj->set_method_id("flat_rate");
		$shippingItemObj->set_total($postData['packagePrice']);

		$instalmentsSubscriptionObj->set_payment_method($paymentGateways[$paymentGateway]);
		$instalmentsSubscriptionObj->update_dates($dates);
		
		$instalmentsSubscriptionObj->add_item($shippingItemObj); 
		$instalmentsSubscriptionObj->calculate_totals(); 
		
		if(
			isset($postData['customSelectedPackage']) &&
			!empty($postData['customSelectedPackage'])
		){
			update_post_meta($instalmentOrderID, '_customSelectedPackageForInstalment', $postData['customSelectedPackage']);
			update_post_meta($instalmentsSubscriptionID, '_customSelectedPackageForInstalment', $postData['customSelectedPackage']);
		}
		
		return [$instalmentOrderID, $instalmentsSubscriptionID];
	}	
}

function getUserBillingShippingAddressFunc($userID){
	$address = [];
	
	if($userID){		
		$userObj = get_user_by('ID', $userID);
		
		$fname = $userObj->first_name;
		$lname = $userObj->last_name;
		$email = $userObj->user_email;
		$address_1 = get_user_meta($userID, 'billing_address_1', true);
		$address_2 = get_user_meta($userID, 'billing_address_2', true);
		$city = get_user_meta($userID, 'billing_city', true);
		$postcode  = get_user_meta($userID, 'billing_postcode', true);
		$country = get_user_meta($userID, 'billing_country', true);
		$state = get_user_meta($userID, 'billing_state', true);
		$address = [
			'first_name' => $fname,
			'last_name'  => $lname,
			'email' => $email,
			'address_1'  => $address_1,
			'address_2'  => $address_2,
			'city' => $city,
			'state' => $state,
			'postcode' => $postcode,
			'country' => $country,
		];		
	}
	
	return $address;
}

function setUserMembershipProgrammaticallyFunc($userID, $planID, $note="Programmatically added order and membership.", $isReturn=0){
	if(
		is_null(get_post($planID)) ||
		(
			!function_exists('wc_memberships') &&
			!$userID &&
			!$planID		
		)
	){
		return; 
	}	
	
	$args = [
		'plan_id' => $planID,
		'user_id' => $userID,
	];	
	
	wc_memberships_create_user_membership($args);
	$userMembership = wc_memberships_get_user_membership($userID, $args['plan_id']);
	$userMembership->add_note($note);
	
	if($isReturn && $userMembership) return $userMembership->get_id();
}

function getOrderSubscriptionPriceFunc($orderObj, $orderItems, $postData, $isWidget=0){
	if(
		!empty($orderObj) &&
		!empty($orderItems) &&
		!empty($postData)
	){
		$subscriptionPrice = 47;
		$techFeeProduct = 47100;
		$isActualPackagePrice = $monthlyTechFee = $packageSubscriptionPrice = 0;
		$productCategories = isset($postData['selectedPackage']) ? wp_get_post_terms($postData['selectedPackage'], ['product_cat'], ['fields' => 'slugs']) : [];
		
		if(
			isset($postData['packagePrice']) && 
			$postData['packagePrice'] == 0
		){
			return [
				'subscriptionPrice' => 0,
				'subscriptionTotalPrice' => 0,
				'packageSubscriptionPrice' => 0
			];				
		}
		
		if(!empty($orderItems)){			
			foreach($orderItems as $orderItem){
				$productID = $orderItem->get_product_id();
				if($productID == $techFeeProduct) $monthlyTechFee = 1;
			}
		}		
		
		if(
			(
				isset($postData['isSubscriptionOnly']) && 
				$postData['isSubscriptionOnly']
			) ||
			(
				isset($postData['isUnlockReset']) && 
				$postData['isUnlockReset']
			) ||
			in_array('simple-product-without-subscription', $productCategories)
		){
			$isActualPackagePrice = 1;
			$subscriptionPrice = $postData['packagePrice'];
		}
		
		if(
			isset($postData['packageNextBilling']) &&
			!empty($postData['packageNextBilling']) &&
			$postData['packageNextBilling'] > date("Y-m-d")
		){	
			$subscriptionTotalPrice = ($isActualPackagePrice) ? $subscriptionPrice : (isset($postData['packagePrice']) ? $postData['packagePrice'] : 0);
		}
		else{		
			$subscriptionTotalPrice = ($isActualPackagePrice) ? $subscriptionPrice : ((isset($postData['packagePrice']) ? $postData['packagePrice'] : 0)+$subscriptionPrice);
		}
		
		if(isset($postData['isChallengeReset']) && $postData['isChallengeReset']) $subscriptionTotalPrice = (isset($postData['packagePrice']) ? $postData['packagePrice'] : 0);
		
		if(isset($postData['selectedPackage'])){
			if($postData['selectedPackage'] == "custom-package"){					
				$subscriptionPrice	= (isset($postData['packageDownpaymentPrice']) && $postData['packageDownpaymentPrice']) ? $postData['packageDownpaymentPrice'] : (isset($postData['packagePrice']) ? $postData['packagePrice'] : $subscriptionPrice);
				
				$subscriptionTotalPrice = (isset($postData['packageDownpaymentPrice']) && $postData['packageDownpaymentPrice']) ? $postData['packageDownpaymentPrice'] : (isset($postData['packagePrice']) ? $postData['packagePrice'] : $subscriptionTotalPrice);
				
				if($monthlyTechFee) $subscriptionPrice = $subscriptionTotalPrice = $packageSubscriptionPrice = get_post_meta($techFeeProduct, '_subscription_price', true);
			}
			else{
				$packageSubscriptionPrice = get_post_meta($postData['selectedPackage'], '_subscription_price', true);
				/* Start Script Iframe Widget */
				if($isWidget) $subscriptionPrice = $packageSubscriptionPrice;				
				/* End Script Iframe Widget */
			}
		}

		return [
			'subscriptionPrice' => $subscriptionPrice,
			'subscriptionTotalPrice' => $subscriptionTotalPrice,
			'packageSubscriptionPrice' => $packageSubscriptionPrice
		];	
	}
}
/* End Custom Script */
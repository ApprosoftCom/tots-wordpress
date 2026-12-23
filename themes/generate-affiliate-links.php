<?php
function generateProductAffiliateLinksForKreweCaptainFunc(){	
	ob_start();
		$formHtml = '';
		$formHtml .= '
		<style>
			.affiliate-products-warpper .affiliate-products{
				margin: 25px auto;
				width: 60%;
				overflow: hidden;
			}
			.affiliate-products-warpper .affiliate-products label{
				font-weight: bold;
			}
			#generate-affiliate-link{
				float: right;
			}
			#affiliate-products-form .woocommerce-error,
			#affiliate-products-form .woocommerce-success{
				display: none;
			}
			a.copy-affiliate-link,
			a.affiliate-link-endabled,
			a.affiliate-link-disabled{			
				width: 115px;
			}
			table.krewe-captain-affiliate-link{
				font-size: 14px;
			}
			table.krewe-captain-affiliate-link th,
			table.krewe-captain-affiliate-link td{
				padding: 1rem 0.5rem;
			}
			a.affiliate-link-disabled{
				background-color: #EF3E46;
			}
		</style>
		';
		
		if(is_user_logged_in()){
			global $wpdb;
			$affiliateProducts = [];
			$errorMessage = $successMessage = '';
			$userID = get_current_user_id();
			$userRoles = isKreweCaptainUserFunc($userID);
			
			if(
				!empty($userRoles) &&
				in_array("krewe_captain", $userRoles)
			){
				if(
					isset($_GET['id']) &&
					$_GET['id'] &&
					isset($_GET['status'])
				){
					$affiliateStatus = $wpdb->get_var('
					SELECT 
						ID 
					FROM 
						'.$wpdb->prefix.'_affiliate_products_links 
					WHERE
						krewe_captain_id = '.$userID.' AND
						id = '.$_GET['id'].'
					');

					if($affiliateStatus){
						$updateStatus = $wpdb->update(
							$wpdb->prefix.'_affiliate_products_links', 
							[
								'status' => $_GET['status']
							], 
							[
								'krewe_captain_id' => $userID,
								'id' => $_GET['id']
							]
						);
						
						if($updateStatus) $successMessage = 'Status successfully updates!';
						else $errorMessage = 'An error occur while processing your request!';
					}
					else $errorMessage = 'Sorry you are not allowed to update affiliate status!';
				}
					
				$affiliateLinks = $wpdb->get_results('
				SELECT 
					ID,
					affiliate_product_id,
					affiliate_link,
					status,
					created_at	
				FROM 
					'.$wpdb->prefix.'_affiliate_products_links 
				WHERE
					krewe_captain_id = '.$userID.'
				');
				
				$args = [
					'post_type' => 'product',
					'posts_per_page' => -1,
					'tax_query' => [
						[
							'taxonomy' => 'product_cat',
							'field' => 'slug',
							'terms' => ['affiliate-products']
						]
					]
				];
				
				$productsQuery = new WP_Query($args);		
				
				$formHtml .= '<div class="affiliate-products-warpper">';
					if($productsQuery->have_posts()){
						wp_enqueue_script('select2-min-js', get_stylesheet_directory_uri()."/includes/js/select2.min.js");
						wp_enqueue_style('select2-min-css', get_stylesheet_directory_uri()."/includes/css/select2.min.css");
						
						$formHtml .= '
						<script type="text/javascript">
							jQuery(document).ready(function() {
								jQuery("#affiliate-product-link").select2({ 
									dropdownAutoWidth: true, 
									width: "100%"
								});
								
								jQuery("#affiliate-products-form").submit(function(){
									var returnStatus = true;
									var curFormElm = jQuery(this);
									var productID = jQuery("#affiliate-product-link").val();
									jQuery(".woocommerce-error, .woocommerce-success").hide();
									jQuery(".woocommerce-error .error-messages, .woocommerce-success .success-messages").html("");
									
									if(productID == ""){
										jQuery(".woocommerce-error .error-messages").html("Please select affiliate product!");
										jQuery(".woocommerce-error").show();
										returnStatus = false;
									}
									
									if(!returnStatus){
										jQuery("html, body").animate({
											scrollTop: jQuery("#affiliate-products-form").offset().top - 200
										}, 1000);							
										return false;
									}
									
									var data = {
										action: "generate-krewe-captain-affiliate-link",
										productID: productID
									}
									
									jQuery(curFormElm).find(".form-overlay").css("display", "flex");
									
									jQuery.post("'.admin_url("admin-ajax.php").'", data, function(response){
										if(response){
											jQuery(curFormElm).find(".form-overlay").css("display", "none");
											
											if(response.indexOf("success") >= 0){
												jQuery(".woocommerce-success").show();
												jQuery(".woocommerce-success .success-messages").html("Affiliate link successfully added!");
												setTimeout(function(){
													window.location.reload();
												}, 1000);
											}	
											else if(response.indexOf("nocheckout") >= 0){
												jQuery(".woocommerce-error").show();
												jQuery(".woocommerce-error .error-messages").html("No checkout page link is provided please contact to administrator!");
											}								
											else if(response.indexOf("affiliatealreadyexists") >= 0){
												jQuery(".woocommerce-error").show();
												jQuery(".woocommerce-error .error-messages").html("Affiliate link already generated for this product!");
											}
											else{
												jQuery(".woocommerce-error").show();
												jQuery(".woocommerce-error .error-messages").html("An error occurred while processing your request!");
											}
											
											jQuery("html, body").animate({
												scrollTop: jQuery("#affiliate-products-form").offset().top - 200
											}, 1000);							
										}
									});
									
									return false;
								});
								
								jQuery(document).on("click", "a.copy-affiliate-link", function(){
									var curElm = jQuery(this);
									copyToClipboard(curElm.attr("href"));
									curElm.text("Copied");
									setTimeout(function(){ curElm.text("Copy"); }, 2000);
									return false;
								});
								
								jQuery("a.affiliate-link-disabled").hover(function(){
									jQuery(this).text("Enable");
								}, function(){
									jQuery(this).text("Disabled");
								});								
								
								jQuery("a.affiliate-link-endabled").hover(function(){
									jQuery(this).text("Disabled");
								}, function(){
									jQuery(this).text("Enable");
								});
							});
							
							function copyToClipboard(copyText) {
								var $tempObj = jQuery("<input>");
								jQuery("body").append($tempObj);
								$tempObj.val(copyText).select();
								document.execCommand("copy");
								$tempObj.remove();
							}						
						</script>
						';			
						
						$formHtml .= '<form action="" method="post" id="affiliate-products-form" class="affiliate-products">';
							$formHtml .= '<div class="error woocommerce-error" '.($errorMessage ? "style='display:block;'" : "").'><div class="error-messages">'.$errorMessage.'</div></div>';
							$formHtml .= '<div class="woocommerce-message woocommerce-success" '.($successMessage ? "style='display:block;'" : "").'><div class="success-messages">'.$successMessage.'</div></div>';			
							$formHtml .= '<div class="form-overlay">Please wait...</div>';
							
							$formHtml .= '<div class="form-group">';
								$formHtml .= '<label for="affiliate-product-link">Select Product</label>';
								$formHtml .= '<select name="affiliate-product-link" class="package-select2" id="affiliate-product-link">';
									$formHtml .= '<option value="">Select Product</option>';			
									while($productsQuery->have_posts()){
										$productsQuery->the_post();
										$productID = get_the_ID();
										$productTItle = get_the_title();
										
										$affiliateProducts[$productID] = $productTItle;
										$formHtml .= '<option value="'.$productID.'">'.$productTItle.'</option>';
									}
								$formHtml .= '</select>';	
							$formHtml .= '</div>';
							$formHtml .= '<br>';
							$formHtml .= '<div class="form-group">';
								$formHtml .= '<input type="submit" value="Generate Link" id="generate-affiliate-link" name="generate-affiliate-link" />';
							$formHtml .= '</div>';
						$formHtml .= '</form>';	
					}
					else{
						$formHtml .= '<strong>No Products Found!</strong>';
					}
					
					$formHtml .= '<h2>Generated Affiliate Links</h2>';
					$formHtml .= '<table class="krewe-captain-affiliate-link">';
						$formHtml .= '<tr>';
							$formHtml .= '<th>Product</th>';
							$formHtml .= '<th>Link</th>';
							$formHtml .= '<th>Create At</th>';
							$formHtml .= '<th>Copy</th>';
							$formHtml .= '<th>Status</th>';
						$formHtml .= '</tr>';
						if(!empty($affiliateLinks)){
							foreach($affiliateLinks as $affiliateLink){								
								$enableText = (isset($affiliateLink->status) && $affiliateLink->status) ? "Enabled" : "Disabled";
								$enableClass = (isset($affiliateLink->status) && $affiliateLink->status) ? "affiliate-link-endabled" : "affiliate-link-disabled";
								
								$updateStatusLink = add_query_arg([
									'id' => $affiliateLink->ID,
									'status' => ((isset($affiliateLink->status) && $affiliateLink->status) ? 0 : 1)
								], home_url("/generate-affiliate-links"));
								
								$formHtml .= '<tr>';
									$formHtml .= '<td>'.get_the_title($affiliateLink->affiliate_product_id).'</td>';
									$formHtml .= '<td>'.$affiliateLink->affiliate_link.'</td>';
									$formHtml .= '<td>'.$affiliateLink->created_at.'</td>';
									$formHtml .= '<td>';
										$formHtml .= '<a href="'.$affiliateLink->affiliate_link.'" class="copy-affiliate-link elementor-button-link elementor-button elementor-size-small elementor-animation-grow">Copy</a>';
									$formHtml .= '</td>';
									$formHtml .= '<td>';
										$formHtml .= '<a href="'.$updateStatusLink.'" class="'.$enableClass.' elementor-button-link elementor-button elementor-size-small elementor-animation-grow">'.$enableText.'</a>';
									$formHtml .= '</td>';
								$formHtml .= '</tr>';							
							}
						}
						else{
							$formHtml .= '<tr><td colspan="4" align="center"><strong>No Link Generated Yet!</strong></td></tr>';
						}
					$formHtml .= '</table>';	
				$formHtml .= '</div>';	
			}
			else{
				$formHtml .= '<p><strong>You need krewe captain role to access this page!</strong></p>';
			}
		}
		else{
			$formHtml .= '<p><strong>Please login to access this page!</strong></p>';
		}
		
		echo $formHtml;
	$contents = ob_get_contents();
	ob_get_clean();
	
	return $contents;
}

add_shortcode('generate-krewe-captain-affiliate-links', 'generateProductAffiliateLinksForKreweCaptainFunc');

add_action('wp_ajax_generate-krewe-captain-affiliate-link', 'generateKreweCaptainAffiliateLinkFunc');
add_action('wp_ajax_nopriv_generate-krewe-captain-affiliate-link', 'generateKreweCaptainAffiliateLinkFunc');

function generateKreweCaptainAffiliateLinkFunc(){
	if(
		isset($_POST['productID']) &&
		$_POST['productID']
	){
		global $wpdb;
		$userID = get_current_user_id();
		
		$affiliateStatus = $wpdb->get_var('
		SELECT 
			ID 
		FROM 
			'.$wpdb->prefix.'_affiliate_products_links 
		WHERE
			krewe_captain_id = '.$userID.' AND
			affiliate_product_id = '.$_POST['productID'].'
		');

		if($affiliateStatus){
			echo 'affiliatealreadyexists';
			exit;
		}

		$checkoutID = get_post_meta($_POST['productID'], '_product_affiliate_checkout_id', true);
		
		if($checkoutID){
			$currentDate = date("Y-m-d h:i:s");
			
			$affiliateLink = add_query_arg([
				'affiliate_id' => randomAuthCode(8),
			], get_permalink($checkoutID));
			
			$status = $wpdb->insert($wpdb->prefix."_affiliate_products_links", [
				'krewe_captain_id' => $userID,
				'affiliate_product_id' => $_POST['productID'],
				'affiliate_link' => $affiliateLink,
				'status' => 1,
				'created_at' => $currentDate,
				'updated_at' => $currentDate
			]);
			
			echo ($status) ? 'success' : 'error';
		}
		else{
			echo 'nocheckout';
		}
	}
	else{
		echo 'error';
	}

	exit;
}

function isKreweCaptainUserFunc($userID){
	$userRoles = [];
	if($userID){
		$userDeta = get_userdata($userID);
		if(isset($userDeta->roles)) $userRoles = $userDeta->roles;
	}
	
	return $userRoles;
}

function getAffiliateStatusByIdFunc($affiliateID){
	$affiliateDetails = [];
	
	if($affiliateID){
		global $wpdb;
		$affiliateDetails = $wpdb->get_row('
		SELECT 
			ID,
			krewe_captain_id,
			affiliate_product_id
		FROM 
			'.$wpdb->prefix.'_affiliate_products_links 
		WHERE
			affiliate_link LIKE "%affiliate_id='.$affiliateID.'" AND
			status = 1
		');	
	}
	
	return $affiliateDetails;
}

function updateOrderAffiliateDetailsFunc($productID, $orderID, $subscriptionID){
	if($productID){					
		$commissionType = get_post_meta($productID, '_product_affiliate_type', true);				
		$commissionPrice = get_post_meta($productID, '_product_affiliate_commission', true);
		$commissionSetupPrice = get_post_meta($productID, '_product_affiliate_setup_commission', true);
		
		if($orderID){
			if($commissionType) update_post_meta($orderID, '_product_affiliate_type', $commissionType);
			if($commissionPrice) update_post_meta($orderID, '_product_affiliate_commission', $commissionPrice);
			if($commissionSetupPrice) update_post_meta($orderID, '_product_affiliate_setup_commission', $commissionSetupPrice);
		}
		
		if($subscriptionID){
			if($commissionType) update_post_meta($subscriptionID, '_product_affiliate_type', $commissionType);
			if($commissionPrice) update_post_meta($subscriptionID, '_product_affiliate_commission', $commissionPrice);
			if($commissionSetupPrice) update_post_meta($subscriptionID, '_product_affiliate_setup_commission', $commissionSetupPrice);
		}
	}
}
=== WallView AR for WooCommerce ===
Contributors: maxicards
Tags: augmented reality, wall art, 3d, poster, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let shoppers see your posters, canvases and framed photos on their own wall, at their exact size, in 3D and in augmented reality.

== Description ==

**WallView shows wall art at its real size, on the shopper's own wall.**

A "View on your wall" button appears on your product pages. One tap opens a 3D preview of the artwork at its exact size (seen from 3 metres, with its width and height written next to it). On a phone, a second tap opens the camera and puts the artwork on the wall, at the real size. The shopper cannot make it bigger or smaller by mistake: what they see is what they will hang.

WallView is made for wall art only: posters and art prints, stretched canvases and framed photos.

= What the shopper sees =

* A 3D model of the artwork, made from your product picture and the chosen size.
* Real thickness: 0.5 cm for a poster, 3 cm for a canvas (with the picture wrapped on the edges), 2 cm for a frame.
* Frames (black, white, oak) and a white mat (passe-partout) they can try on, if you allow it.
* The sizes of a variable product as buttons; choosing one also selects it in the add-to-cart form.
* **iPhone and iPad**: AR Quick Look, anchored on the wall.
* **Android**: WebXR in Chrome (with Google Play Services for AR), placed on the wall.
* **Computer**: the 3D preview at real size, with a message to open the page on a phone.

= Sizes are found automatically =

WallView reads the size in this order, most specific first:

1. the WallView size of the variation or of the product (WallView tab of the product);
2. the WooCommerce width × height of the variation or of the product (Shipping tab), converted from your store unit;
3. a size attribute or variation such as "50 x 70 cm", "50x70", "12 x 16 in", '18" x 24"', "29,7 x 42" or "A3".

When the shopper picks another variation, the button and the preview follow. In the preview, the sizes are listed from the smallest to the largest; before a choice, the smallest one is shown.

= Where the button goes =

* Classic themes (Storefront and others): after the add-to-cart button by default; before it, or before the product meta, in the settings.
* Block themes (Twenty Twenty-Five and others): the "WallView button" block is added after the add-to-cart block of the single product template. You can move it in the Site Editor.
* Anywhere else: the `[wallview]` shortcode (`[wallview id="123"]` for another product, `text="See it on your wall"` for another label).
* The button is never shown twice on the same product.

= Private and light =

* No account, no API key, no external service, no tracking. WallView never sends anything to anyone.
* The camera image never leaves the shopper's phone: the camera is handled by the phone itself (AR Quick Look or WebXR).
* The 3D file is made in the shopper's browser from your product picture. Nothing is stored on your server.
* Product pages stay fast: only an 8 KB script and a 5 KB style sheet (3 KB together once compressed) are loaded with the page, and only where a button is shown. The 3D viewer and its libraries (about 1.2 MB, around 340 KB compressed) are downloaded from your own site when the shopper taps the button.

= Settings =

WooCommerce > Settings > WallView: which products show the button, its position, text and colours, the default type (poster, canvas, framed photo), default frame and mat, frame and mat widths, shopper choice, WooCommerce dimensions on or off, units (as written, centimetres or inches) and the iPhone placement mode.

Each product has a WallView tab: show or hide the button, type, artwork size (width, height, unit), "size includes the frame", frame, mat, and an optional artwork picture (the flat artwork file, when the main product image is a mock-up). Each variation has a WallView size field.

== Installation ==

1. Install and activate WooCommerce.
2. Install WallView AR for WooCommerce from Plugins > Add New, or upload the zip file, then activate it.
3. Open WooCommerce > Settings > WallView to choose the button position and the defaults.
4. Make sure your wall art products have a size: a WallView size, a WooCommerce width × height, or a size attribute such as "50 x 70 cm". The WallView tab of each product shows the size it found.

== Frequently Asked Questions ==

= Does it need an account or a subscription? =

No. Everything runs on your site and in the shopper's browser. There is no account, no key and no external service.

= Which phones show the artwork live on the wall? =

iPhone and iPad with AR Quick Look (Safari, and Chrome on iOS), and Android phones that support ARCore, in Chrome with "Google Play Services for AR". Other devices show the 3D preview at real size with a short explanation.

= The wall is not detected. What can the shopper do? =

Move the phone slowly and aim at a part of the wall with some texture or light. Plain white walls in low light are hard to detect for every phone; this is a limit of the phone's AR system.

= Is the size including the frame? =

By default the size of the product is the artwork size, and the frame and the mat are added around it. If your sizes are the outside of the frame, tick "Size includes the frame" in the WallView tab of the product.

= My WooCommerce dimensions are the size of the parcel. =

Untick "WooCommerce dimensions" in WooCommerce > Settings > WallView, and use the WallView size or a size attribute instead.

= Can I use another picture than the product image? =

Yes: choose an "Artwork picture" in the WallView tab of the product. Use the flat artwork file (no frame, no room mock-up). The picture is cropped to the chosen size like a print shop would do.

= My images are on a CDN. =

The browser paints the picture into the 3D model, so a picture on another domain must allow it (CORS header `Access-Control-Allow-Origin`). Pictures served by your own site always work.

= Does it work with block themes and page builders? =

Yes. Block themes get the WallView button block after the add-to-cart block; page builders can use the `[wallview]` shortcode.

= Does it slow down my store? =

No. The page only loads a small script and a small style sheet on product pages with a button. The viewer is downloaded on the first tap.

= Is it compatible with High-Performance Order Storage (HPOS)? =

Yes. WallView does not touch orders, the cart or the checkout.

== Screenshots ==

1. The "View on your wall" button on a product page, with the size of the chosen variation.
2. The 3D preview at real size, with the sizes and the frame and mat choices.
3. A canvas: 3 cm deep, the picture wrapped on the edges.
4. A framed photo sold in inches (12 x 16 in), white frame and mat.
5. On a phone: the preview and the live camera button.
6. The WallView tab of a product, with the size WallView found.
7. WooCommerce > Settings > WallView.

== Third-party libraries ==

WallView includes these libraries, unchanged except for one import path (the bare "three" import is replaced by the path of the bundled copy, so that no import map and no CDN are needed):

* model-viewer 4.4.0 by Google, Apache License 2.0. Source: https://github.com/google/model-viewer (file: assets/vendor/model-viewer/model-viewer-module.min.js, built from @google/model-viewer 4.4.0 on npm).
* three.js 0.183.2, MIT License. Source: https://github.com/mrdoob/three.js (files: assets/vendor/three/build/three.module.min.js, three.core.min.js, examples/jsm/exporters/USDZExporter.js).
* fflate 0.8.2 (shipped with three.js), MIT License. Source: https://github.com/101arrowz/fflate

The Apache License 2.0 is compatible with version 3 of the GPL; WallView is licensed "GPLv2 or later", so the whole plugin can be distributed under GPLv3.

The WallView 3D engine (assets/js/engine and assets/js/wallview-viewer.js) is plain, readable JavaScript written for this plugin.

== Privacy ==

WallView does not collect, store or send any personal data. It sets no cookie. It makes no request to any external server: all files are loaded from your own site. The camera is opened by the phone's own AR system (AR Quick Look or WebXR); the camera image is never sent to the page, to your site or to anyone else.

== Changelog ==

= 1.0.0 =
* First release: "View on your wall" button (WooCommerce hook, block and shortcode), 3D preview at real size, AR on iPhone (USDZ, wall anchoring) and Android (WebXR), sizes from WallView fields, WooCommerce dimensions or attributes, variations, posters, canvases and framed photos, frames and mat.

== Upgrade Notice ==

= 1.0.0 =
First release.

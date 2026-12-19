<template>
    <LoadingComponent :props="loading" />
    <section class="mb-0 product-fit-screen">
        <div class="container product-fit-container">
            <div class="row">
                <div class="col-12">
                    <CategoryBreadcrumbComponent :categories="categories" />
                    <br />
                </div>

                <div v-if="images.length" class="col-12 md:col-6 lg:col-5 product-gallery-col">
                    <Swiper dir="ltr" :spaceBetween="10" :navigation="true" :noSwiping="true" :autoHeight="true"
                        :observer="true" :observeParents="true" :resizeObserver="true" :modules="modules"
                        class="gallery-swiper" :thumbs="{ swiper: thumbsSwiper }">
                        <SwiperSlide v-for="(image, index) in images" :key="index" class="w-full">
                            <inner-image-zoom :src="image" :zoomSrc="zooms[index]" zoomType="hover" />
                            <!-- <vue-image-zoomer
                                :regular="image"
                                :zoom="zooms[index]"
                            >
                                <img :src="image" />
                            </vue-image-zoomer> -->
                        </SwiperSlide>
                    </Swiper>

                    <Swiper dir="ltr" @swiper="setThumbsSwiper" :spaceBetween="12" :slidesPerView="4" :freeMode="true"
                        :watchSlidesProgress="true" :modules="modules" class="thumb-swiper">
                        <SwiperSlide v-for="(image, index) in images" :key="index"
                            class="w-full cursor-pointer rounded-lg border border-gray-200 transition-all duration-500">
                            <img class="w-full rounded-lg border-2 border-gray-200 transition-all duration-500"
                                :src="image" alt="gallery" loading="lazy" />
                        </SwiperSlide>
                    </Swiper>
                </div>

                <div v-else class="col-12 md:col-6 lg:col-5 product-gallery-col">
                    <img :src="product.image" alt="products" class="w-full rounded-2xl" loading="lazy" />
                </div>

                <div class="col-12 md:col-6 lg:col-7 lg:pl-10 product-info-col">
                    <h2 class="text-lg sm:text-2xl font-bold capitalize mb-4 sm:mb-5">
                        {{ product.name }}
                    </h2>
                    <h3 v-if="product.has_pnd_price" class="flex flex-wrap items-start gap-2 mb-2">
                        <span class="text-xl sm:text-2xl font-bold">
                            {{
                                currencyFormat(
                                    temp.price,
                                    setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol,
                                    setting.site_currency_position
                                )
                            }}
                        </span>
                        <del v-if="product.is_offer" class="text-lg font-bold text-shopperz-red">
                            {{
                                currencyFormat(
                                    temp.oldPrice,
                                    setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol,
                                    setting.site_currency_position
                                )
                            }}
                        </del>
                        <span class="text-xs sm:text-sm font-semibold sm:mt-3">
                            (included shipping and all taxes)
                        </span>
                    </h3>
                    <span v-if="product.has_no_return_price" class="text-sm font-semibold text-green-600 mb-2">
                        No Return Price:
                        {{
                            currencyFormat(
                                temp.noReturnPrice,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position
                            )
                        }}
                    </span>

                    <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 mb-6 pb-6" v-if="
                        product.rating_star_count > 0 && reviews.length > 0
                    ">
                        <starRating border-color="#FFBC1F" :rounded-corners="true" :padding="2.5" :border-width="2.5"
                            :star-size="11" class="-mt-0.5" inactive-color="#FFFFFF" active-color="#FFBC1F"
                            :round-start-rating="false" :show-rating="false" :read-only="true" :max-rating="5" :rating="product.rating_star / product.rating_star_count
                                " />
                        <div v-if="product.rating_star_count > 0" class="flex items-center gap-1">
                            <span class="text-base font-medium whitespace-nowrap text-text">
                                {{
                                    (
                                        product.rating_star /
                                        product.rating_star_count
                                    ).toFixed(1)
                                }}
                            </span>
                            <span
                                class="text-base font-medium whitespace-nowrap text-text hover:text-primary cursor-pointer">
                                ({{ product.rating_star_count }}
                                {{
                                    product.rating_star_count > 1
                                        ? $t("label.reviews")
                                        : $t("label.review")
                                }})
                            </span>
                        </div>
                    </div>

                    <VariationComponent v-if="
                        initialVariations.length > 0 && variationComponent
                    " :method="selectedVariationMethod" :variations="initialVariations" />
                    <div class="mt-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <button @click="toggleSizeChart"
                                class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition">
                                Size Chart
                            </button>

                            <button @click="toggleMeasurementImages"
                                class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition">
                                How to Measure Your Size
                            </button>
                        </div>

                        <div v-if="showSizeChart" class="overflow-x-auto">
                            <h3 class="text-lg font-bold mb-3">Size Chart (Inch)</h3>


                            <table v-if="sizeRows.length > 0" class="w-full text-sm text-left border-collapse">
                                <thead class="bg-gray-100 text-gray-700">
                                    <tr>
                                        <th v-for="(col, index) in sizeColumns" :key="index"
                                            class="px-4 py-2 border-b font-medium">
                                            {{ col }}
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="(row, rIndex) in sizeRows" :key="rIndex" class="hover:bg-gray-50">
                                        <td v-for="(col, cIndex) in sizeColumns" :key="cIndex"
                                            class="px-4 py-2 border-b text-gray-600">
                                            {{ row[col] || '-' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>


                            <div v-else class="text-center text-gray-500">
                                No size chart available
                            </div>
                        </div>

                        <div v-if="showMeasurementImages" class="mt-4">
                            <h3 class="text-lg font-bold mb-3">How to Measure Your Size</h3>

                            <Swiper v-if="measurementImages.length > 0" dir="ltr" :spaceBetween="12"
                                :slidesPerView="1" :navigation="true" :modules="modules"
                                class="measurement-swiper">
                                <SwiperSlide v-for="(image, index) in measurementImages" :key="index">
                                    <img :src="image" alt="how to measure size"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50 object-contain" />
                                </SwiperSlide>
                            </Swiper>

                            <div v-else class="text-center text-gray-500">
                                No measurement guide available
                            </div>
                        </div>
                    </div>


                    <span class="text-lg font-semibold">
                        Same Day Dispatch(SDD)
                    </span>
                    <dl class="flex flex-wrap items-center gap-x-4 sm:gap-x-6 gap-y-3 mb-6 sm:mb-8">
                        <dt class="capitalize text-lg font-semibold">
                            {{ $t("label.quantity") }}:
                        </dt>
                        <dd class="flex flex-wrap items-center gap-4 sm:gap-6">
                            <div class="flex items-center gap-1 w-20 p-1 rounded-full bg-[#F7F7FC]">
                                <button type="button" disabled
                                    class="lab-fill-circle-minus text-lg leading-none transition-all duration-300 cursor-not-allowed opacity-50"></button>
                                <input type="number" v-model="temp.quantity" v-on:keypress="onlyNumber($event)"
                                    v-on:keyup="quantityUp" disabled
                                    class="text-center w-full h-5 text-sm font-medium" />
                                <button type="button" disabled
                                    class="lab-fill-circle-plus text-lg leading-none transition-all duration-300 cursor-not-allowed opacity-50"></button>
                            </div>
                            <div v-if="
                                !initialVariations.length ||
                                selectedVariation != null
                            ">
                                <p v-if="temp.stock > 0" class="capitalize">
                                    {{ $t("label.available") }}:
                                    <b>({{ temp.stock }}) </b>
                                    {{ product.unit }}
                                </p>
                                <p v-else class="capitalize text-danger">
                                    {{ $t("label.stock_out") }}
                                </p>
                            </div>
                        </dd>
                    </dl>

                    <dl v-if="temp.quantity > 1" class="flex flex-wrap items-center gap-x-6 gap-y-3 mb-8">
                        <dt class="capitalize text-lg font-semibold">
                            {{ $t("label.total_price") }}:
                        </dt>
                        <dd class="flex items-center gap-6 text-green-500 font-semibold text-lg">
                            {{
                                currencyFormat(
                                    temp.totalPrice,
                                    setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol,
                                    setting.site_currency_position
                                )
                            }}
                        </dd>
                    </dl>

                    <div class="flex flex-wrap items-center gap-2 mb-8 sm:mb-10 product-action-row">
                        <button @click.prevent="buyNow" :disabled="enableAddToCardButton && initialVariations.length === 0" type="button" :class="enableAddToCardButton === false
                            ? 'shadow-btn-primary !bg-primary'
                            : ''
                            "
                            class="flex items-center justify-center gap-3 px-8 h-12 leading-12 rounded-full transition-all duration-500 bg-slate-400 text-white">
                            <i class="lab-line-bag text-xl"></i>
                            <span class="whitespace-nowrap font-bold">
                                Buy Now
                            </span>
                        </button>

                        <!--   <router-link
                            :to="{ name: 'frontend.checkout' }"
                            class="flex items-center gap-3 px-8 h-12 leading-12 rounded-full transition-all duration-500 bg-slate-400 text-white"
                            >{{ $t("button.buy_now") }}</router-link
                        >

                         <button
                            type="button"
                            @click="
                                wishlist((product.wishlist = !product.wishlist))
                            "
                            :class="
                                product.wishlist
                                    ? 'text-primary'
                                    : 'text-secondary'
                            "
                            class="flex items-center gap-3 px-8 h-12 leading-12 rounded-full transition-all duration-500 shadow-btn-secondary bg-white"
                        >
                            <i
                                :class="
                                    product.wishlist
                                        ? 'lab-fill-heart'
                                        : 'lab-line-heart'
                                "
                                class="lab-line-heart text-xl"
                            ></i>
                            <span class="whitespace-nowrap font-bold">{{
                                $t("button.favorite")
                            }}</span>
                        </button> -->
                        <!-- Share Product Button -->
                        <button @click="shareProduct" type="button"
                            class="w-[145px] flex items-center justify-center gap-3 px-8 h-12 leading-12 rounded-full transition-all duration-500 bg-slate-400 text-white hover:bg-green-600">
                            <i class="fa-solid fa-share"></i>
                            <span class="whitespace-nowrap font-bold">Refer & Earn</span>
                        </button>
                        <button @click="showReferInfo = true" type="button">

                            <i class="fa-solid fa-circle-info"></i>

                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="mb-2">
        <div class="container mx-auto px-2">
            <div class="bg-white shadow-lg rounded-xl overflow-hidden">
                <div class="p-3 sm:p-6">
                    <h3 class="text-base sm:text-2xl font-semibold mb-3 sm:mb-6 text-gray-800 text-center">
                        {{ $t("label.delivery_turnaround_time") }}
                    </h3>

                    <!-- Mobile View: One row -->
                    <div class="sm:hidden text-xs font-medium text-gray-700">
                        <div class="grid grid-cols-5 gap-1 text-center">
                            <div>
                                <div class="text-gray-500">Intracity</div>
                                <div>1–2d</div>
                            </div>
                            <div>
                                <div class="text-gray-500">Within</div>
                                <div>2–3d</div>
                            </div>
                            <div>
                                <div class="text-gray-500">Metro</div>
                                <div>1–3d</div>
                            </div>
                            <div>
                                <div class="text-gray-500">ROI</div>
                                <div>5–6d</div>
                            </div>
                            <div>
                                <div class="text-gray-500">Special</div>
                                <div>7–8d</div>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop View -->
                    <div class="hidden sm:block">
                        <table class="w-full text-sm text-left text-gray-700">
                            <thead class="bg-gray-100 text-xs uppercase tracking-wider text-gray-700 border-b">
                                <tr>
                                    <th class="px-4 py-3">Intracity</th>
                                    <th class="px-4 py-3">Within-Zone</th>
                                    <th class="px-4 py-3">Metro</th>
                                    <th class="px-4 py-3">ROI</th>
                                    <th class="px-4 py-3">Special Zone</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-2">1–2 days</td>
                                    <td class="px-4 py-2">2–3 days</td>
                                    <td class="px-4 py-2">1–3 days</td>
                                    <td class="px-4 py-2">5–6 days</td>
                                    <td class="px-4 py-2">7–8 days</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-12">
        <div>
            <div class="p-4 sm:p-6 md:p-8">
                <div class="bg-white shadow-xl rounded-3xl border border-[#D9DBE9] w-full">
                    <!-- Tabs -->
                    <nav
                        class="flex overflow-x-auto whitespace-nowrap gap-2 sm:gap-4 p-3 sm:py-6 sm:px-8 optionsBtn scroll-smooth scrollbar-hide">
                        <button type="button" @click.prevent="
                            multiTargets(
                                $event,
                                'tab-btn',
                                'tab-div',
                                'tab_details'
                            )
                            "
                            class="tab-btn active text-sm sm:text-base font-bold py-2 px-4 sm:py-3.5 sm:px-8 rounded-full border border-[#D9DBE9] flex-shrink-0">
                            {{ $t("label.details") }}
                        </button>

                        <button type="button" @click.prevent="
                            multiTargets(
                                $event,
                                'tab-btn',
                                'tab-div',
                                'tab_videos'
                            )
                            "
                            class="tab-btn text-sm sm:text-base font-bold py-2 px-4 sm:py-3.5 sm:px-8 rounded-full border border-[#D9DBE9] flex-shrink-0">
                            {{ $t("label.videos") }}
                        </button>

                        <button type="button" @click.prevent="
                            multiTargets(
                                $event,
                                'tab-btn',
                                'tab-div',
                                'tab_shipping_and_return'
                            )
                            "
                            class="tab-btn text-sm sm:text-base font-bold py-2 px-4 sm:py-3.5 sm:px-8 rounded-full border border-[#D9DBE9] flex-shrink-0">
                            {{ $t("label.return") }}
                        </button>

                        <button type="button" @click.prevent="
                            multiTargets(
                                $event,
                                'tab-btn',
                                'tab-div',
                                'tab_reviews'
                            )
                            "
                            class="tab-btn text-sm sm:text-base font-bold py-2 px-4 sm:py-3.5 sm:px-8 rounded-full border border-[#D9DBE9] flex-shrink-0">
                            {{ $t("label.reviews") }}
                        </button>
                    </nav>

                    <!-- Tab: Details -->
                    <div id="tab_details"
                        class="tab-div active shadow-lg p-4 sm:p-8 sm:pt-6 bg-white rounded-lg border-t border-[#D9DBE9]">
                        <h3 class="capitalize text-2xl sm:text-3xl font-bold mb-4">
                            {{ $t("label.product_details") }}
                        </h3>
                        <div class="text-description" v-html="product.details"></div>
                    </div>

                    <!-- Tab: Videos -->
                    <div id="tab_videos"
                        class="tab-div shadow-lg p-4 sm:p-8 sm:pt-6 bg-white rounded-lg border-t border-[#D9DBE9]">
                        <h3 class="capitalize text-2xl sm:text-3xl font-bold mb-4">
                            {{ $t("label.product_videos") }}
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <iframe v-for="video in videos" :src="video.link" class="w-full h-48 sm:h-64 rounded-2xl"
                                allowfullscreen></iframe>
                        </div>
                    </div>

                    <!-- Tab: Shipping & Return -->
                    <div id="tab_shipping_and_return"
                        class="tab-div shadow-lg p-4 sm:p-8 sm:pt-6 bg-white rounded-lg border-t border-[#D9DBE9]">
                        <h3 class="capitalize text-2xl sm:text-3xl font-bold mb-4">
                            {{ $t("label.product_shipping_and_return") }}
                        </h3>
                        <div class="text-description" v-html="product.shipping_and_return"></div>
                    </div>

                    <!-- Tab: Reviews -->
                    <div v-if="
                        product.rating_star_count > 0 && reviews.length > 0
                    " id="tab_reviews"
                        class="tab-div shadow-lg p-4 sm:p-8 sm:pt-6 bg-white rounded-lg border-t border-[#D9DBE9]">
                        <h3 class="capitalize text-2xl sm:text-3xl font-bold mb-4">
                            {{ $t("label.product_reviews") }}
                        </h3>

                        <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 mb-6 pb-6">
                            <starRating border-color="#FFBC1F" :rounded-corners="true" :padding="2.5"
                                :border-width="2.5" :star-size="11" class="-mt-0.5" inactive-color="#FFFFFF"
                                active-color="#FFBC1F" :round-start-rating="false" :show-rating="false"
                                :read-only="true" :max-rating="5" :rating="product.rating_star /
                                    product.rating_star_count
                                    " />
                            <div v-if="product.rating_star_count > 0" class="flex items-center gap-1">
                                <span class="text-base font-medium text-text">
                                    {{
                                        (
                                            product.rating_star /
                                            product.rating_star_count
                                        ).toFixed(1)
                                    }}
                                </span>
                                <span class="text-base font-medium text-text hover:text-primary cursor-pointer">
                                    ({{ product.rating_star_count }}
                                    {{
                                        product.rating_star_count > 1
                                            ? $t("label.reviews")
                                            : $t("label.review")
                                    }})
                                </span>
                            </div>
                        </div>

                        <div v-for="review in reviews" :key="review.id" class="mb-8">
                            <h4 class="text-lg font-semibold capitalize mb-2">
                                {{ review.name }}
                            </h4>
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <starRating border-color="#FFBC1F" inactive-color="#FFFFFF" active-color="#FFBC1F"
                                    :rounded-corners="true" :padding="2.5" :border-width="2.5" :star-size="11"
                                    class="-mt-0.5" :round-start-rating="false" :show-rating="false" :read-only="true"
                                    :max-rating="5" :rating="review.star" />
                            </div>
                            <p class="mb-4">{{ review.review }}</p>
                            <div class="flex flex-wrap gap-4" v-if="review.images.length > 0">
                                <img v-for="reviewImage in review.images" :key="reviewImage" :src="reviewImage"
                                    alt="image" class="w-20 h-20 object-cover rounded-lg" />
                            </div>
                        </div>

                        <button v-if="product.rating_star_count > reviews.length" @click.prevent="readMore"
                            type="button"
                            class="flex items-center justify-center gap-2 w-fit mx-auto text-primary text-lg font-medium capitalize">
                            <span>{{ $t("label.read_more") }}</span>
                            <i class="lab-line-down-arrow text-sm -mt-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section v-if="relatedProducts.length > 0" class="mb-10 sm:mb-20">
        <div class="container">
            <div class="flex items-center justify-between gap-4 mb-5 sm:mb-7">
                <h2 class="text-2xl sm:text-4xl font-bold capitalize">
                    {{ $t("label.related_products") }}
                </h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                <ProductListComponent v-if="relatedProducts.length > 0" :products="relatedProducts" />
            </div>
        </div>
    </section>
    <!-- MODAL -->
    <teleport to="body">
        <div v-if="showReferInfo"
            class="fixed inset-0 z-[9999] bg-black/50 flex items-end sm:items-center justify-center">

            <div
                class="bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl flex flex-col h-full sm:h-auto sm:max-h-[90dvh]">

                <!-- HEADER -->
                <div class="flex justify-between items-center p-4 border-b shrink-0">
                    <h2 class="text-lg font-bold">Refer & Earn Details</h2>
                    <button @click="closeModal" class="text-gray-600 text-xl">
                        ✖
                    </button>
                </div>

                <!-- CONTENT -->
                <div class="flex-1 overflow-y-auto p-4 overscroll-contain" style="-webkit-overflow-scrolling: touch;">

                    <section class="space-y-4 text-sm leading-relaxed">

                        <h1 class="text-lg font-bold">
                            Refer & Earn Program – Terms & Conditions
                        </h1>

                        <p>
                            Jaja Trends Refer & Earn Program के अंतर्गत रजिस्टर्ड यूज़र अपने यूनिक
                            <strong>Refer Link</strong> के माध्यम से Jaja Trends के प्रोडक्ट्स को
                            अपने दोस्तों, परिवार या अन्य लोगों के साथ शेयर कर सकते हैं।
                        </p>

                        <p>
                            जब कोई ग्राहक Refer Link के माध्यम से Jaja Trends वेबसाइट पर आकर
                            प्रोडक्ट खरीदता है और ऑर्डर सफलतापूर्वक पूरा हो जाता है,
                            तो रेफर करने वाले यूज़र को <strong>₹50 का रिवॉर्ड</strong> प्रदान किया जाएगा।
                        </p>

                        <h2 class="font-semibold text-base">Reward Eligibility</h2>

                        <p>रिवॉर्ड निम्नलिखित शर्तों के पूरा होने पर ही मान्य होगा:</p>

                        <ul class="list-disc pl-5 space-y-1">
                            <li>ऑर्डर सफलतापूर्वक डिलीवर हो चुका हो।</li>
                            <li>संबंधित प्रोडक्ट की Return Period पूरी तरह समाप्त हो चुकी हो।</li>
                            <li>यदि ऑर्डर Cancel या Return किया जाता है तो उस पर कोई रिवॉर्ड प्रदान नहीं किया जाएगा।
                            </li>
                        </ul>

                        <h2 class="font-semibold text-base">Reward Credit</h2>

                        <p>
                            Return Period समाप्त होने के बाद पात्र रिवॉर्ड राशि यूज़र के
                            <strong>Jaja Balance</strong> में स्वतः जोड़ दी जाएगी।
                        </p>

                        <!-- SAME TEXT -->
                        <h2 class="font-semibold text-base">Withdrawal</h2>
                        <p>
                            यूज़र अपने Jaja Balance में उपलब्ध राशि को
                            <strong>Withdraw Option</strong> के माध्यम से निकाल सकते हैं।
                            इसके लिए यूज़र को अपनी वैध Bank Account Details दर्ज करनी होंगी,
                            जिसके बाद राशि संबंधित बैंक खाते में ट्रांसफर कर दी जाएगी।
                        </p>

                        <h2 class="font-semibold text-base">Changes to the Program</h2>
                        <p>
                            Jaja Trends किसी भी समय बिना पूर्व सूचना के Refer & Earn Program के
                            नियमों, शर्तों या रिवॉर्ड स्ट्रक्चर में बदलाव करने, संशोधन करने
                            या इस प्रोग्राम को समाप्त करने का अधिकार सुरक्षित रखता है।
                        </p>

                    </section>

                </div>

            </div>
        </div>
    </teleport>
</template>
<script>
import { ref } from "vue";
import { Swiper, SwiperSlide } from "swiper/vue";
import { FreeMode, Navigation, Thumbs } from "swiper/modules";
import LoadingComponent from "../components/LoadingComponent";
import starRating from "vue-star-rating";
import targetService from "../../../services/targetService";
import router from "../../../router";
import CategoryBreadcrumbComponent from "../components/CategoryBreadcrumbComponent";
import ProductListComponent from "../components/ProductListComponent";
import VariationComponent from "../components/VariationComponent";
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";
import { useHead } from "@vueuse/head";
import InnerImageZoom from "vue-inner-image-zoom";
import axios from 'axios';

export default {
    name: "ProductDetailsComponent",
    components: {
        VariationComponent,
        ProductListComponent,
        CategoryBreadcrumbComponent,
        starRating,
        Swiper,
        SwiperSlide,
        LoadingComponent,
        "inner-image-zoom": InnerImageZoom,
    },
    setup() {
        const thumbsSwiper = ref(null);
        const setThumbsSwiper = (swiper) => {
            thumbsSwiper.value = swiper;
        };
        return {
            thumbsSwiper,
            setThumbsSwiper,
            modules: [FreeMode, Navigation, Thumbs],
        };
    },
    data() {
        return {
            showSizeChart: false,
            showMeasurementImages: false,
            sizeColumns: [],
            sizeRows: [],
            showReferInfo: false,


            loading: {
                isActive: false,
            },
            props: {
                search: {
                    slug: null,
                    review_limit: 3,
                },
            },
            enableAddToCardButton: true,
            selectedVariation: null,
            productArray: {},
            variationComponent: false,
            initProduct: {
                isVariation: false,
                variationId: null,
                sku: null,
                hsncode: null,
                stock: 0,
                quantity: 1,
                discount: 0,
                price: 0,
                oldPrice: 0,
                noReturnPrice: 0,
                totalPrice: 0,
            },
            temp: {
                name: "",
                image: "",
                isVariation: false,
                variationId: null,
                productId: 0,
                sku: null,
                stock: 0,
                taxes: {},
                shipping: {},
                quantity: 1,
                discount: 0,
                price: 0,
                oldPrice: 0,
                noReturnPrice: 0,
                totalPrice: 0,
            },
        };
    },
    computed: {
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        categories: function () {
            return this.$store.getters[
                "frontendProductCategory/ancestorsAndSelf"
            ];
        },
        initialVariations: function () {
            return this.$store.getters[
                "frontendProductVariation/initialVariation"
            ];
        },
        product: function () {
            return this.$store.getters["frontendProduct/show"];
        },
        measurementImages: function () {
            return this.product.measurement_images || [];
        },
        images: function () {
            return this.$store.getters["frontendProduct/showImages"];
        },
        videos: function () {
            return this.$store.getters["frontendProduct/showVideos"];
        },
        reviews: function () {
            return this.$store.getters["frontendProduct/showReviews"];
        },
        relatedProducts: function () {
            return this.$store.getters["frontendProduct/relatedProducts"];
        },
        zooms: function () {
            return this.$store.getters["frontendProduct/showSlides"];
        },
    },
    mounted() {
        this.show();
        this.showRelatedProduct();
        const ref = this.$route.query.ref;

        if (ref) {
            localStorage.setItem("referred_by", ref);
            localStorage.setItem("redirect_after_login", window.location.href);
        }
    },
    methods: {

        toggleSizeChart() {
            this.showSizeChart = !this.showSizeChart;

            // first time open pe API call karo
            if (this.showSizeChart && this.sizeRows.length === 0) {
                this.getSizeChart(this.product.id);
            }
        },
        toggleMeasurementImages() {
            this.showMeasurementImages = !this.showMeasurementImages;
        },
        getSizeChart(productId) {
            axios.get(`/size-chart/${productId}`)
                .then(res => {
                    console.log("FULL RESPONSE:", res.data);

                    if (res.data.success && res.data.data) {
                        this.sizeColumns = res.data.data.columns || [];
                        this.sizeRows = res.data.data.rows || [];
                    } else {
                        this.sizeColumns = [];
                        this.sizeRows = [];
                    }

                    console.log("Columns:", this.sizeColumns);
                    console.log("Rows:", this.sizeRows);
                })
                .catch(err => {
                    console.error(err);
                    this.sizeColumns = [];
                    this.sizeRows = [];
                });
        },
        openModal() {
            this.showReferInfo = true
            document.body.style.overflow = 'hidden'
        },
        closeModal() {
            this.showReferInfo = false
            document.body.style.overflow = ''
        },
        onlyNumber: function (e) {
            return appService.onlyNumber(e);
        },
        currencyFormat: function (amount, decimal, currency, position) {
            return appService.currencyFormat(
                amount,
                decimal,
                currency,
                position
            );
        },

        multiTargets: function (
            event,
            commonBtnClass,
            commonDivClass,
            targetID
        ) {
            targetService.multiTargets(
                event,
                commonBtnClass,
                commonDivClass,
                targetID
            );
        },
        wishlist: function (toggle) {
            this.$store
                .dispatch("frontendWishlist/toggle", {
                    product_id: this.product.id,
                    toggle: toggle,
                })
                .then((res) => { })
                .catch((err) => {
                    if (err.response.status === 401) {
                        this.product.wishlist = false;
                        router.push({ name: "auth.login" });
                    }
                });
        },
        readMore: function () {
            this.props.search.review_limit += 1;
            this.show();
        },
        show: function () {
            if (typeof this.$route.params.slug !== "undefined") {
                this.loading.isActive = true;
                this.props.search.slug = this.$route.params.slug;
                this.$store
                    .dispatch("frontendProduct/show", this.props.search)
                    .then((res) => {
                        this.initProduct = {
                            isVariation: false,
                            variationId: null,
                            sku: res.data.data.sku,
                            hsncode: res.data.data.hsncode,
                            stock: res.data.data.stock,
                            quantity: 1,
                            discount: 0,
                            price: res.data.data.price,
                            oldPrice: res.data.data.old_price,
                            noReturnPrice: res.data.data.no_return_price || res.data.data.price,
                            totalPrice: res.data.data.price,
                        };
                        this.temp = {
                            name: res.data.data.name,
                            image: res.data.data.image,
                            isVariation: false,
                            variationId: null,
                            productId: res.data.data.id,
                            sku: res.data.data.sku,
                            hsncode: res.data.data.hsncode,
                            stock: res.data.data.stock,
                            taxes: res.data.data.taxes,
                            shipping: res.data.data.shipping,
                            quantity: 1,
                            discount: 0,
                            price: res.data.data.price,
                            oldPrice: res.data.data.old_price,
                            noReturnPrice: res.data.data.no_return_price || res.data.data.price,
                            totalPrice: res.data.data.price,
                        };

                        this.$store
                            .dispatch(
                                "frontendProductCategory/ancestorsAndSelf",
                                res.data.data.category_slug
                            )
                            .then((categoryRes) => {
                                this.loading.isActive = false;
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                            });

                        this.$store
                            .dispatch(
                                "frontendProductVariation/initialVariation",
                                res.data.data.id
                            )
                            .then((initVariationRes) => {
                                if (initVariationRes.data.data.length > 0) {
                                    this.variationComponent = true;
                                }
                                if (
                                    !initVariationRes.data.data.length &&
                                    res.data.data.stock > 0
                                ) {
                                    this.enableAddToCardButton = false;
                                }
                                this.loading.isActive = false;
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                            });

                        if (
                            Object.keys(res.data.data.seo) &&
                            res.data.data.seo.title &&
                            res.data.data.seo.description
                        ) {
                            let metaData = [
                                {
                                    name: "title",
                                    content: res.data.data.seo.title,
                                },
                                {
                                    name: "description",
                                    content: res.data.data.seo.description,
                                },
                            ];

                            if (
                                res.data.data.seo.thumb &&
                                res.data.data.seo.cover
                            ) {
                                metaData.push({
                                    content: res.data.data.seo.thumb,
                                });
                                metaData.push({
                                    content: res.data.data.seo.cover,
                                });
                            }

                            useHead({
                                title:
                                    this.setting.company_name +
                                    " - " +
                                    res.data.data.seo.title,
                                meta: metaData,
                            });
                        }
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                    });
            }
        },
        showRelatedProduct: function () {
            if (typeof this.$route.params.slug !== "undefined") {
                this.loading.isActive = true;
                this.props.search.slug = this.$route.params.slug;
                this.$store
                    .dispatch("frontendProduct/relatedProducts", {
                        slug: this.$route.params.slug,
                        rand: 8,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                    });
            }
        },
        selectedVariationMethod: function (variation) {
            this.enableAddToCardButton = true;
            this.selectedVariation = null;

            this.temp.isVariation = this.initProduct.isVariation;
            this.temp.variationId = this.initProduct.variationId;
            this.temp.sku = this.initProduct.sku;
            this.temp.hsncode = this.initProduct.hsncode;
            this.temp.stock = this.initProduct.stock;
            this.temp.quantity = this.initProduct.quantity;
            this.temp.discount = this.initProduct.discount;
            this.temp.price = this.initProduct.price;
            this.temp.oldPrice = this.initProduct.oldPrice;
            this.temp.noReturnPrice = this.initProduct.noReturnPrice;
            this.temp.totalPrice = this.initProduct.price;

            if (variation) {
                this.selectedVariation = variation;

                this.temp.isVariation = true;
                this.temp.variationId = variation.id;
                this.temp.sku = variation.sku;
                this.temp.stock = variation.stock;
                this.temp.quantity = 1;
                this.temp.discount = 0;
                this.temp.price = variation.price;
                this.temp.oldPrice = variation.old_price;
                this.temp.noReturnPrice = variation.no_return_price || variation.price;
                this.temp.totalPrice = variation.price;

                if (variation.stock > 0) {
                    this.enableAddToCardButton = false;
                }
            }
        },
        quantityUp: function () {
            this.temp.quantity = 1;
            this.totalPriceSetup();
        },
        quantityIncrement: function () {
            this.temp.quantity = 1;
            this.totalPriceSetup();
        },
        quantityDecrement: function () {
            this.temp.quantity = 1;
            this.totalPriceSetup();
        },
        totalPriceSetup: function () {
            this.temp.quantity = 1;
            this.temp.totalPrice = this.temp.price;
        },
        buyNow: function () {
            this.addToCart(true);
        },
        addToCart: function (redirectToCheckout = false) {
            if (this.initialVariations.length > 0 && !this.selectedVariation) {
                alertService.error("Please select variation first");
                return;
            }

            this.enableAddToCardButton = true;

            const cartItems = this.$store.getters["frontendCart/lists"]; // get cart items

            const existingItem = cartItems.find(item => {
                return (
                    item.product_id === this.temp.productId &&
                    item.variation_id === this.temp.variationId
                );
            });

            if (existingItem) {
                alertService.error("Product already added in cart!");
                this.enableAddToCardButton = false;
                return;
            }

            this.enableAddToCardButton = true;
            this.productArray = {
                name: this.temp.name,
                product_id: this.temp.productId,
                image: this.temp.image,
                variation_names: "",
                variation_id: this.temp.variationId,
                sku: this.temp.sku,
                hsncode: this.temp.hsncode,
                stock: this.temp.stock,
                taxes: this.temp.taxes,
                shipping: this.temp.shipping,
                quantity: 1,
                discount: this.temp.discount,
                price: this.temp.price,
                regular_price: this.temp.price,
                no_return_price: this.temp.noReturnPrice,
                old_price: this.temp.oldPrice,
                total_price: this.temp.price,
            };

            if (this.selectedVariation) {
                this.$store
                    .dispatch(
                        "frontendProductVariation/ancestorsToString",
                        this.selectedVariation.id
                    )
                    .then((res) => {
                        this.productArray.variation_names = res.data.data;
                        this.variationComponent = false;
                        this.$store
                            .dispatch("frontendCart/lists", this.productArray)
                            .then((res) => {
                                alertService.success(
                                    this.$t("message.add_to_cart")
                                );
                                if (redirectToCheckout) {
                                    this.$router.push({ name: "frontend.checkout" });
                                }
                                this.variationComponent = true;
                                this.productArray = {};
                                this.selectedVariation = null;
                                this.temp.isVariation =
                                    this.initProduct.isVariation;
                                this.temp.variationId =
                                    this.initProduct.variationId;
                                this.temp.sku = this.initProduct.sku;
                                this.temp.hsncode = this.initProduct.hsncode;
                                this.temp.stock = this.initProduct.stock;
                                this.temp.quantity = this.initProduct.quantity;
                                this.temp.discount = this.initProduct.discount;
                                this.temp.price = this.initProduct.price;
                                this.temp.oldPrice = this.initProduct.oldPrice;
                                this.temp.noReturnPrice = this.initProduct.noReturnPrice;
                                this.temp.totalPrice = this.initProduct.price;
                            })
                            .catch((err) => {
                                alertService.error(
                                    this.$t("message.maximum_quantity")
                                );
                                this.variationComponent = true;
                                this.selectedVariation = null;
                                this.temp.stock = this.initProduct.stock;
                                this.temp.quantity = this.initProduct.quantity;
                            });
                    })
                    .catch((err) => { });
            } else {
                this.$store
                    .dispatch("frontendCart/lists", this.productArray)
                    .then((res) => {
                        alertService.success(this.$t("message.add_to_cart"));
                        if (redirectToCheckout) {
                            this.$router.push({ name: "frontend.checkout" });
                        }
                        this.enableAddToCardButton = false;
                        this.productArray = {};
                        this.selectedVariation = null;
                        this.temp.isVariation = this.initProduct.isVariation;
                        this.temp.variationId = this.initProduct.variationId;
                        this.temp.sku = this.initProduct.sku;
                        this.temp.hsncode = this.initProduct.hsncode;
                        this.temp.stock = this.initProduct.stock;
                        this.temp.quantity = this.initProduct.quantity;
                        this.temp.discount = this.initProduct.discount;
                        this.temp.price = this.initProduct.price;
                        this.temp.oldPrice = this.initProduct.oldPrice;
                        this.temp.noReturnPrice = this.initProduct.noReturnPrice;
                        this.temp.totalPrice = this.initProduct.price;
                    })
                    .catch((err) => {
                        alertService.error(this.$t("message.maximum_quantity"));
                        this.enableAddToCardButton = false;
                        this.selectedVariation = null;
                        this.temp.stock = this.initProduct.stock;
                        this.temp.quantity = this.initProduct.quantity;
                    });
            }
        },
        async shareProduct() {

            const user = this.$store.getters.authInfo;


            if (!user || !user.id) {
                alert("Please login to use Refer & Earn");
                this.$router.push({ name: "auth.login" });
                return;
            }

            const referralCode = user.username;


            const baseUrl = window.location.origin + '/product/share/' + this.product.slug;

            const shareUrl = `${baseUrl}?ref=${referralCode}&v=${Date.now()}`;

            const price = this.currencyFormat(
                this.temp.price,
                this.setting.site_digit_after_decimal_point,
                this.setting.site_default_currency_symbol,
                this.setting.site_currency_position
            );

            const shareText = shareUrl;
            const waUrl = `https://wa.me/?text=${encodeURIComponent(shareText)}`;

            if (navigator.share && !navigator.userAgent.includes('Windows')) {
                navigator.share({
                    url: shareUrl,
                }).catch(() => {
                    window.open(waUrl, "_blank");
                });
            } else {
                window.open(waUrl, "_blank");
                navigator.clipboard.writeText(shareText).catch(() => { });
            }
        },
    },
    watch: {
        $route() {
            this.show();
            this.showRelatedProduct();
        },
    },
};
</script>

<style scoped>
.product-gallery-col :deep(.iiz__img) {
width: 100% !important;
}

.iiz[data-v-d1255c78] {
width: 100% !important;
}

.measurement-swiper :deep(.swiper-slide) {
    display: flex;
    align-items: center;
}

.measurement-swiper img {
    max-height: 520px;
}

@media (max-width: 767px) {
    .product-fit-container {
        max-width: none;
        width: 100%;
        padding-left: 8px;
        padding-right: 8px;
    }

    .product-gallery-col,
    .product-info-col {
        padding-left: 8px;
        padding-right: 8px;
    }

    .product-gallery-col :deep(.gallery-swiper),
    .product-gallery-col :deep(.thumb-swiper) {
        width: 100%;
    }

    .product-gallery-col :deep(.gallery-swiper) {
        height: auto !important;
        min-height: 0 !important;
        margin-bottom: 8px !important;
    }

    .product-gallery-col :deep(.gallery-swiper .swiper-wrapper),
    .product-gallery-col :deep(.gallery-swiper .swiper-slide) {

        min-height: 0 !important;
        max-height: none !important;

    }

    .product-gallery-col :deep(.gallery-swiper .swiper-slide) {
        display: flex;
        flex-direction: column;
    }

    .product-gallery-col :deep(.iiz),
    .product-gallery-col :deep(.iiz__figure) {
        display: block;
        width: 100%;
        height: fit-content;
        margin: 0;
        line-height: 0;
    }

    .product-gallery-col :deep(.iiz > div),
    .product-gallery-col :deep(.iiz picture) {
        display: block;
        line-height: 0;
    }

    .product-gallery-col :deep(.iiz__img) {
        width: 100%;
        max-width: none;
        height: auto;
        display: block;
        object-fit: contain;
        vertical-align: top;
    }

    .product-gallery-col :deep(.thumb-swiper img) {
        aspect-ratio: 1 / 1;
        object-fit: cover;
    }

    .measurement-swiper img {
        max-height: 360px;
    }

    .product-action-row > button,
    .product-action-row > button:first-child {
        flex: 1 1 0;
        min-width: 0;
        padding-left: 12px;
        padding-right: 12px;
    }

    .product-action-row > button:last-child {
        flex: 0 0 auto;
    }
}
</style>

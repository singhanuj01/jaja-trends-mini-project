<template>
    <LoadingComponent :props="loading" />
    <header :class="isSticky === true
        ? 'fixed top-0 left-0 z-30 w-full mb-5 sm:mb-8 shadow-xs bg-white'
        : 'mb-5 sm:mb-8 shadow-xs bg-white'
        ">
        <div class="container py-3.5 px-4 lg:py-0">
            <div class="flex items-center justify-between gap-3 sm:gap-5">
                <!--  Logo & Mobile Responsive Start -->
                <div class="flex items-center flex-shrink-0 gap-3 sm:gap-5">
                    <button type="button" class="leading-none block lg:hidden" @click.prevent="
                        showTarget('mobile-sidebar-canvas', 'canvas-active')
                        ">
                        <i class="lab-line-humburger text-xl"></i>
                    </button>

                    <router-link :to="{ name: 'frontend.home' }"
                        class="router-link-active router-link-exact-active flex-shrink-0">
                        <img class="w-24 sm:w-32" :src="setting.theme_logo" alt="logo" loading="lazy" />
                    </router-link>
                </div>

                <form @submit.prevent="search"
                    class="flex lg:hidden min-w-0 flex-1 h-10 rounded-3xl items-center gap-2 px-3 border border-gray-100 bg-gray-100 transition-all duration-300 focus-within:border-primary focus-within:bg-white">
                    <button class="lab-line-search text-lg flex-shrink-0"></button>
                    <input id="searchSomething" v-model="searchProduct" @keyup="searchElement"
                        class="w-full min-w-0 h-full text-sm" type="search" :placeholder="$t('label.search') + '...'" />
                    <button type="button" @click="startVoiceSearch" class="flex-shrink-0 text-lg" title="Voice Search">
                        <i class="fa-solid fa-microphone"></i>
                    </button>
                </form>

                <!--  Logo & Mobile Responsive End -->

                <!-- MenuBar Start -->
                <nav class="header-nav hidden lg:block">
                    <ul class="header-nav-list">
                        <li class="header-nav-item">
                            <router-link class="header-nav-menu" :class="checkIsPathAndRoutePathSame('/home')
                                ? 'router-link-active router-link-exact-active'
                                : ''
                                " :to="{ name: 'frontend.home' }">
                                {{ $t("label.home") }}
                            </router-link>
                        </li>

                        <li class="header-nav-item">
                            <button type="button" class="header-nav-menu down-arrow">
                                {{ $t("label.categories") }}
                            </button>
                            <div
                                class="fixed top-[64px] left-0 z-10 w-full origin-top scale-y-0 transition-all duration-300">
                                <div class="container">
                                    <div class="w-full rounded-b-2xl shadow-paper bg-white">
                                        <nav class="w-full flex items-center justify-center">
                                            <router-link v-for="(
category, index
                                                ) in categories" :key="index" :to="{
                                                    name: 'frontend.product',
                                                    query: {
                                                        category: category.slug,
                                                    },
                                                }" @mouseover.prevent="
                                                    activeTab =
                                                    'category_' +
                                                    category.slug
                                                    "
                                                class="capitalize text-sm font-semibold tracking-wide px-5 py-4 transition-all duration-300 relative before:content-[''] before:absolute before:bottom-0 before:left-0 before:h-0.5 before:bg-primary hover:text-primary"
                                                :class="{
                                                    'text-primary before:w-full before:transition-all before:duration-300':
                                                        activeTab ===
                                                        'category_' +
                                                        category.slug,
                                                }">
                                                {{ category.name }}
                                            </router-link>
                                        </nav>
                                        <div v-for="category in categories">
                                            <div v-if="
                                                category.children.length > 0
                                            " :class="{
                                                block:
                                                    activeTab ===
                                                    'category_' +
                                                    category.slug,
                                                hidden:
                                                    activeTab !==
                                                    'category_' +
                                                    category.slug,
                                            }" class="flex items-start gap-5 pb-5 border-t border-gray-200">
                                                <div class="w-60 h-80 flex-shrink-0 pt-5 pl-5">
                                                    <img class="w-full h-full object-top object-cover rounded-lg"
                                                        :src="category.cover" alt="category" loading="lazy" />
                                                </div>
                                                <div class="w-full h-80 thin-scrolling pt-5 pr-5">
                                                    <div class="w-full grid gap-5 grid-cols-3">
                                                        <div v-for="children in category.children" class="self-start">
                                                            <h3
                                                                class="text-sm font-semibold capitalize pb-3 border-b border-slate-200">
                                                                <router-link :to="{
                                                                    name: 'frontend.product',
                                                                    query: {
                                                                        category:
                                                                            children.slug,
                                                                    },
                                                                }"
                                                                    class="hover:text-primary transition-all duration-300">
                                                                    {{
                                                                        children.name
                                                                    }}
                                                                </router-link>
                                                            </h3>

                                                            <nav v-if="
                                                                children
                                                                    .children
                                                                    .length >
                                                                0
                                                            " class="flex flex-col mt-2">
                                                                <MenuChildrenComponent :categories="children.children
                                                                    " />
                                                            </nav>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>

                        <li class="header-nav-item">
                            <router-link class="header-nav-menu" :class="checkIsPathAndRoutePathSame('/offers')
                                ? 'router-link-active router-link-exact-active'
                                : ''
                                " :to="{ name: 'frontend.offers' }">
                                {{ $t("label.offers") }}
                            </router-link>
                        </li>
                    </ul>
                </nav>
                <!-- MenuBar End -->

                <!-- Mobile Search Start -->
                <form @submit.prevent="search"
                    class="hidden w-full lg:w-80 h-10 rounded-3xl lg:flex items-center gap-2 px-4 border border-gray-100 bg-gray-100 transition-all duration-300 focus-within:border-primary focus-within:bg-white">
                    <button class="lab-line-search text-lg flex-shrink-0"></button>
                    <input v-model="searchProduct" class="w-full h-full" type="search"
                        :placeholder="$t('label.search') + '...'" />
                    <button type="button" @click="startVoiceSearch" class="flex-shrink-0 text-xl" title="Voice Search">
                        <i class="fa-solid fa-microphone"></i>
                    </button>
                </form>
                <!-- Mobile Search Start -->

                <!-- Language Start -->
                <!-- <div v-if="
                    setting.site_language_switch ===
                    enums.activityEnum.ENABLE
                " class="relative group hidden lg:block">
                    <button type="button" class="flex items-center gap-2 py-5 down-arrow">
                        <img :src="language.image" alt="language" class="w-4 h-4 rounded-full" loading="lazy" />
                        <span class="font-semibold capitalize">{{
                            language.name
                            }}</span>
                    </button>

                    <ul
                        class="w-40 absolute top-16 ltr:right-0 rtl:left-0 shadow-paper rounded-lg z-10 p-2 bg-white transition-all duration-300 origin-top scale-y-0 group-hover:scale-y-100">
                        <li v-for="(LoopLanguage, index) in languages" :key="index" @click.prevent="
                            changeLanguage(
                                LoopLanguage.id,
                                LoopLanguage.code
                            )
                            "
                            class="flex items-center gap-3 px-2 py-1.5 rounded-lg relative w-full cursor-pointer transition-all duration-300 hover:bg-slate-100">
                            <img :src="LoopLanguage.image" alt="flags" class="w-4 flex-shrink-0" loading="lazy" />
                            <span class="text-sm font-medium capitalize flex-auto">{{ LoopLanguage.name }}</span>
                        </li>
                    </ul>
                </div> -->
                <!-- Language End -->

                <!-- Wishlist Start -->
                <router-link class="hidden lg:block relative" :to="{ name: 'frontend.wishlist' }">
                    <i class="lab-line-heart text-xl"></i>
                    <span v-if="wishlists.length > 0"
                        class="absolute top-2 ltr:-right-2 rtl:-left-2 text-[10px] font-medium h-4 px-1 !leading-[14px] text-center rounded-full border border-white text-white bg-primary">
                        {{ wishlists.length }}
                    </span>
                </router-link>
                <!-- WishList End -->

                <!-- My Account Start -->
                <div class="relative hidden lg:block group">
                    <button type="button" class="lab-line-user text-xl py-5"></button>
                    <div v-if="logged"
                        class="w-60 absolute top-15 -right-10 z-10 rounded-2xl overflow-hidden shadow-card bg-white transition-all duration-300 origin-top scale-y-0 group-hover:scale-y-100">
                        <div class="flex items-center gap-3 p-4 border-b border-[#EFF0F6]">
                            <img :src="profile.image" alt="avatar"
                                class="w-11 h-11 rounded-full object-cover flex-shrink-0" loading="lazy" />
                            <dl class="w-full">
                                <dt class="font-semibold capitalize whitespace-nowrap mb-0.5">
                                    {{ textShortener(profile.name, 20) }}
                                </dt>
                                <dd class="text-sm font-medium whitespace-nowrap text-text" v-if="profile.phone">
                                    {{ profile.country_code
                                    }}{{ profile.phone }}
                                </dd>
                            </dl>
                        </div>
                        <nav class="flex flex-col py-2">
                            <router-link v-if="
                                profile.role_id !==
                                enums.roleEnum.CUSTOMER &&
                                Object.keys(authDefaultPermission).length >
                                0
                            " class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'admin.dashboard' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-dashboard"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.dashboard") }}
                                </span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'frontend.account.orderHistory' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-bag"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.order_history") }}
                                </span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'frontend.account.returnOrders' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-refresh"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.return_orders") }}
                                </span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'frontend.account.withdrawRequest' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-refresh"></i>
                                <span>Withdraw Request</span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'frontend.account.accountInfo' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-user"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.account_info") }}
                                </span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{
                                    name: 'frontend.account.changePassword',
                                }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-key"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.change_password") }}
                                </span>
                            </router-link>

                            <router-link
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100"
                                :to="{ name: 'frontend.account.address' }">
                                <i class="text-sm text-[#A0A3BD] lab-fill-location"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("menu.address") }}
                                </span>
                            </router-link>

                            <button @click.prevent="logout()"
                                class="flex items-center gap-3 px-4 py-2 transition-all duration-500 hover:bg-gray-100">
                                <i class="text-sm text-[#A0A3BD] lab-fill-logout"></i>
                                <span class="text-sm font-medium capitalize whitespace-nowrap">
                                    {{ $t("button.logout") }}
                                </span>
                            </button>
                        </nav>
                    </div>

                    <div v-else
                        class="w-64 absolute top-15 -right-10 z-10 p-4 rounded-2xl overflow-hidden shadow-card bg-white transition-all duration-300 origin-top scale-y-0 group-hover:scale-y-100">
                        <router-link
                            class="!text-primary !bg-[#FFF4F1] w-full text-center h-12 leading-12 font-semibold tracking-wide rounded-full whitespace-nowrap"
                            :to="{ name: 'auth.signup' }">
                            {{ $t("button.register_your_account") }}
                        </router-link>
                        <span class="block font-medium uppercase text-center py-3">{{ $t("label.or") }}</span>
                        <router-link
                            class="w-full text-center h-12 leading-12 font-semibold tracking-wide rounded-full whitespace-nowrap text-white bg-primary"
                            :to="{ name: 'auth.login' }">
                            {{ $t("button.login_to_your_account") }}
                        </router-link>
                    </div>
                </div>
                <!-- My Account End -->

                <!-- Card Button Start -->
                <button @click.prevent="showTarget('cart-canvas', 'canvas-active')" type="button"
                    class="hidden lg:block flex-shrink-0 relative">
                    <i
                        class="lab-line-bag text-xl w-10 h-10 !leading-10 text-center rounded-full bg-secondary text-white"></i>
                    <span v-if="carts.length > 0"
                        class="absolute top-4 ltr:right-1 rtl:left-1 text-[10px] font-medium h-4 px-1 leading-[14px] text-center rounded-full border border-heading text-white bg-primary">
                        {{ carts.length }}
                    </span>
                </button>

                <!-- <button @click.prevent="downloadApp()" type="button"
                    class="db-btn h-[38px] shadow-[0px_6px_10px_rgba(255,_0,_107,_0.24)] bg-primary text-white downloadBtn" style="width:135px">
                    {{ $t('button.download_app') }}
                </button> -->

                <!--   <img
                    @click.prevent="downloadApp"
                    src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg"
                    alt="Download on Play Store"
                    class="cursor-pointer h-[38px] shadow-[0px_6px_10px_rgba(255,_0,_107,_0.24)]"
                /> -->

                <!-- <button @click.prevent="downloadApp()" type="button"
                    class="db-btn h-[38px] shadow-[0px_6px_10px_rgba(255,_0,_107,_0.24)] bg-light text-black downloadBtn flex items-center justify-center gap-2"
                    style="width: 169px">
                    <i>
                        <svg aria-hidden="true" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" width="18"
                            height="18">
                            <path fill="none" d="M0,0h40v40H0V0z"></path>
                            <g>
                                <path
                                    d="M19.7,19.2L4.3,35.3c0,0,0,0,0,0c0.5,1.7,2.1,3,4,3c0.8,0,1.5-0.2,2.1-0.6l0,0l17.4-9.9L19.7,19.2z"
                                    fill="#EA4335"></path>
                                <path
                                    d="M35.3,16.4L35.3,16.4l-7.5-4.3l-8.4,7.4l8.5,8.3l7.5-4.2c1.3-0.7,2.2-2.1,2.2-3.6C37.5,18.5,36.6,17.1,35.3,16.4z"
                                    fill="#FBBC04"></path>
                                <path d="M4.3,4.7C4.2,5,4.2,5.4,4.2,5.8v28.5c0,0.4,0,0.7,0.1,1.1l16-15.7L4.3,4.7z"
                                    fill="#4285F4"></path>
                                <path
                                    d="M19.8,20l8-7.9L10.5,2.3C9.9,1.9,9.1,1.7,8.3,1.7c-1.9,0-3.6,1.3-4,3c0,0,0,0,0,0L19.8,20z"
                                    fill="#34A853"></path>
                            </g>
                        </svg>
                    </i>
                    {{ $t("button.download_app") }}
                </button> -->

                <!-- Card Button End -->
                <!-- <dl>
                    <dd class="flex gap-1">
                        <a target="_blank" class="router-link-active router-link-exact-active"
                            v-if="setting.site_android_app_link" :href="setting.site_android_app_link">
                            <img class="rounded-lg" :src="setting.image_play_store" alt="app" loading="lazy">
                        </a>
                        <a target="_blank" class="router-link-active router-link-exact-active"
                            v-if="setting.site_ios_app_link" :href="setting.site_ios_app_link">
                            <img class="rounded-lg" :src="setting.image_app_store" alt="app" loading="lazy">
                        </a>
                    </dd>
                </dl> -->
            </div>
            <div v-if="searchProductLists.length > 0"
                class="lg:hidden mt-3 max-h-60 overflow-y-auto rounded-xl p-3 bg-gray-100 shadow-card">
                <ul id="searchProductLists">
                    <li :key="searchProductList.name"
                        class="py-2 px-2 whitespace-nowrap overflow-hidden text-ellipsis rounded-lg transition-all duration-300 hover:bg-white hover:text-primary"
                        @click.prevent="goSearchProduct(searchProductList.slug)"
                        v-for="searchProductList in searchProductLists">
                        {{ searchProductList.name }}
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Notification Start -->
    <div id="order-modal" v-if="orderNotificationStatus" ref="orderNotificationModal" class="modal active ff-modal">
        <div class="modal-dialog max-w-[360px] p-6 text-center relative">
            <button @click.prevent="
                closeOrderNotificationModal('order-modal', 'modal-active')
                " class="modal-close absolute top-4 right-4">
                <i class="fa-regular fa-circle-xmark"></i>
            </button>
            <h3 class="text-[18px] font-semibold leading-8 mb-6">
                {{ orderNotificationMessage }}
                <span class="block">{{
                    $t("message.please_check_your_order_list")
                    }}</span>
            </h3>
            <router-link :to="{ path: '/admin/' + orderNotification.url }"
                class="db-btn h-[38px] shadow-[0px_6px_10px_rgba(255,_0,_107,_0.24)] bg-primary text-white">
                {{ $t("button.let_me_check") }}
            </router-link>
        </div>
    </div>
    <!-- Notification End -->
</template>

<script>
import statusEnum from "../../../enums/modules/statusEnum";
import LoadingComponent from "../../frontend/components/LoadingComponent.vue";
import { onMounted, ref } from "vue";
import targetService from "../../../services/targetService";
import appService from "../../../services/appService";
import activityEnum from "../../../enums/modules/activityEnum";
import roleEnum from "../../../enums/modules/roleEnum";
import MenuChildrenComponent from "../../frontend/components/MenuChildrenComponent";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import { initializeApp } from "firebase/app";
import { getMessaging, getToken, onMessage } from "firebase/messaging";
import _ from "lodash";
import axios from "axios";

export default {
    name: "FrontendNavbarComponent",
    components: { MenuChildrenComponent, LoadingComponent },
    setup() {
        const isSticky = ref();
        onMounted(() => {
            window.addEventListener("scroll", function () {
                let windowScroll = this.scrollY;
                if (windowScroll > 0) {
                    isSticky.value = true;
                } else {
                    isSticky.value = false;
                }
            });
        });
        return { isSticky };
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            searchProductLists: [],
            currentRoute: "",
            defaultLanguage: null,
            enums: {
                activityEnum: activityEnum,
                roleEnum: roleEnum,
            },
            languageProps: {
                paginate: 0,
                order_column: "id",
                order_type: "asc",
                status: statusEnum.ACTIVE,
            },
            categoryTabStatus: false,
            activeTab: null,
            searchProduct: "",
            orderNotificationStatus: false,
            orderNotificationMessage: "",
            orderNotification: {
                permission: false,
                url: "",
            },
        };
    },
    computed: {
        logged: function () {
            return this.$store.getters.authStatus;
        },
        authDefaultPermission: function () {
            return this.$store.getters.authDefaultPermission;
        },
        profile: function () {
            return this.$store.getters.authInfo;
        },
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        language: function () {
            return this.$store.getters["frontendLanguage/show"];
        },
        languages: function () {
            return this.$store.getters["frontendLanguage/lists"];
        },
        categories: function () {
            return this.$store.getters["frontendProductCategory/trees"];
        },
        wishlists: function () {
            return this.$store.getters["frontendWishlist/lists"];
        },
        carts: function () {
            return this.$store.getters["frontendCart/lists"];
        },
    },
    mounted() {
        this.currentRoute = this.$route.path;
        // this.loading.isActive = true;
        this.orderPermissionCheck();
        this.$store
            .dispatch("frontendSetting/lists")
            .then((res) => {
                this.defaultLanguage = res.data.data.site_default_language;
                const globalState = this.$store.getters["globalState/lists"];
                if (globalState.language_id > 0) {
                    this.defaultLanguage = globalState.language_id;
                }

                this.$store
                    .dispatch("frontendLanguage/lists", this.languageProps)
                    .then()
                    .catch();
                this.$store
                    .dispatch("frontendLanguage/show", this.defaultLanguage)
                    .then((res) => {
                        this.$i18n.locale = res.data.data.code;
                        this.$store.dispatch("globalState/init", {
                            language_code: res.data.data.code,
                        });
                    })
                    .catch();

                window.setTimeout(() => {
                    this.$store.dispatch("frontendCart/initOrderType", {
                        order_type: orderTypeEnum.DELIVERY,
                    });

                    if (
                        this.$store.getters.authStatus &&
                        res.data.data.notification_fcm_api_key &&
                        res.data.data.notification_fcm_auth_domain &&
                        res.data.data.notification_fcm_project_id &&
                        res.data.data.notification_fcm_storage_bucket &&
                        res.data.data.notification_fcm_messaging_sender_id &&
                        res.data.data.notification_fcm_app_id &&
                        res.data.data.notification_fcm_measurement_id
                    ) {
                        initializeApp({
                            apiKey: res.data.data.notification_fcm_api_key,
                            authDomain:
                                res.data.data.notification_fcm_auth_domain,
                            projectId:
                                res.data.data.notification_fcm_project_id,
                            storageBucket:
                                res.data.data.notification_fcm_storage_bucket,
                            messagingSenderId:
                                res.data.data
                                    .notification_fcm_messaging_sender_id,
                            appId: res.data.data.notification_fcm_app_id,
                            measurementId:
                                res.data.data.notification_fcm_measurement_id,
                        });
                        const messaging = getMessaging();

                        Notification.requestPermission().then((permission) => {
                            if (permission === "granted") {
                                getToken(messaging, {
                                    vapidKey:
                                        res.data.data
                                            .notification_fcm_public_vapid_key,
                                })
                                    .then((currentToken) => {
                                        if (currentToken) {
                                            axios
                                                .post(
                                                    "/frontend/device-token/web",
                                                    { token: currentToken }
                                                )
                                                .then()
                                                .catch((error) => {
                                                    if (
                                                        error.response.data
                                                            .message ===
                                                        "Unauthenticated."
                                                    ) {
                                                        this.$store.dispatch(
                                                            "loginDataReset"
                                                        );
                                                    }
                                                });
                                        }
                                    })
                                    .catch();
                            }
                        });

                        onMessage(messaging, (payload) => {
                            const notificationTitle =
                                payload.notification.title;
                            const notificationOptions = {
                                body: payload.notification.body,
                                icon: "/images/required/firebase-logo.png",
                            };
                            new Notification(
                                notificationTitle,
                                notificationOptions
                            );

                            if (
                                payload.data.topicName === "new-order-found" &&
                                this.orderNotification.permission
                            ) {
                                this.orderNotificationStatus = true;
                                this.orderNotificationMessage =
                                    payload.notification.body;
                                const audio = new Audio(
                                    res.data.data.notification_audio
                                );
                                audio.play();
                            }
                        });
                    }
                }, 3000);

                this.loading.isActive = false;
            })
            .catch((err) => {
                this.loading.isActive = false;
            });

        // this.loading.isActive = true;
        this.$store
            .dispatch("frontendProductCategory/trees")
            .then((res) => {
                this.loading.isActive = false;
            })
            .catch((err) => {
                this.loading.isActive = false;
            });

        // this.loading.isActive = true;
        this.$store
            .dispatch("frontendWishlist/lists")
            .then((res) => {
                this.loading.isActive = true;
            })
            .catch((err) => {
                this.loading.isActive = true;
            });
    },
    methods: {
        showTarget: function (id, cClass) {
            targetService.showTarget(id, cClass);
        },
        hideTarget: function (id, cClass) {
            targetService.hideTarget(id, cClass);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        checkIsPathAndRoutePathSame(path) {
            if (this.currentRoute === path) {
                return true;
            }
        },
        changeLanguage: function (id, code) {
            this.defaultLanguage = id;
            this.$store
                .dispatch("globalState/set", {
                    language_id: id,
                    language_code: code,
                })
                .then((res) => {
                    this.$store
                        .dispatch("frontendLanguage/show", id)
                        .then((res) => {
                            this.$i18n.locale = res.data.data.code;
                        })
                        .catch();
                })
                .catch();
        },
        logout: function () {
            this.$store
                .dispatch("logout")
                .then((res) => {
                    this.$router.push({ name: "frontend.home" });
                })
                .catch();
        },
        search: function () {
            if (
                typeof this.searchProduct !== "undefined" &&
                this.searchProduct !== ""
            ) {
                this.$router.push({
                    name: "frontend.product",
                    query: { name: this.searchProduct },
                });
                this.searchProduct = "";
                this.searchProductLists = [];
            }
        },
        orderPermissionCheck: function () {
            const permissions = this.$store.getters.authPermission;
            if (permissions.length > 0) {
                _.forEach(permissions, (permission) => {
                    if (permission.name === "online-orders") {
                        if (permission.access === true) {
                            this.orderNotification.permission = true;
                            this.orderNotification.url = permission.url;
                        }
                    }
                });
            }
        },
        closeOrderNotificationModal: function (id, cClass) {
            targetService.hideTarget(id, cClass);
            this.orderNotificationStatus = false;
        },
        searchElement: function () {
            if (this.searchProduct && this.searchProduct.length > 2) {
                let url = `frontend/product`;
                url =
                    url +
                    appService.requestHandler({ name: this.searchProduct });
                axios
                    .get(url)
                    .then((res) => {
                        this.searchProductLists = res.data.data;
                    })
                    .catch();
            } else {
                this.searchProductLists = [];
            }
        },
        goSearchProduct: function (slug) {
            this.searchProductLists = [];
            this.$router.push({
                name: "frontend.product.details",
                params: { slug: slug },
            });
        },
        downloadApp: async function () {
            window.open(
                "https://play.google.com/store/apps/details?id=com.jajatrends.app&hl=en",
                "_blank" // opens in new tab
            );
        },

        startVoiceSearch() {
            const SpeechRecognition =
                window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                alert("Your browser does not support voice search.");
                return;
            }

            const recognition = new SpeechRecognition();
            recognition.lang = "en-US";
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            recognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                console.log("🎤 Voice input:", transcript);
                this.searchProduct = transcript;

                // Optional: focus the active input
                this.$nextTick(() => {
                    const input =
                        document.getElementById("searchSomething") ||
                        document.querySelector("input[type=search]");
                    if (input) input.focus();
                });

                // Call both search methods (you use both in your template)
                this.search(); // Main submit method
                this.searchElement(); // Real-time update method for results
            };

            recognition.onerror = (event) => {
                console.error("Voice search error:", event.error);
            };

            recognition.start();
        },
    },
    watch: {
        $route(to, from) {
            this.currentRoute = to.path;
        },
    },
};
</script>

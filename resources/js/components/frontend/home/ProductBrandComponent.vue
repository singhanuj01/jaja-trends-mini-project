<template>
    <LoadingComponent :props="loading" />

    <section class="mb-6 sm:mb-12" v-if="brands.length > 1">
        <div class="container">
            <h2
                class="capitalize text-2xl sm:text-4xl font-bold mb-6 sm:mb-12 text-gray-900"
            >
                {{ $t("label.popular_brands") }}
            </h2>
            <Swiper
                dir="ltr"
                :speed="800"
                :loop="true"
                :navigation="true"
                :modules="modules"
                class="navigate-swiper"
                :breakpoints="breakpoints"
            >
                <SwiperSlide
                    v-for="brand in brands"
                    :key="brand.id"
                    class="mobile:!w-[140px]"
                >
                    <router-link
                        :to="{
                            name: 'frontend.product',
                            query: { brand: brand.id },
                        }"
                        class="w-full rounded-2xl shadow-md bg-white group border border-gray-200 transition-all hover:shadow-lg"
                    >
                        <figure
                            class="w-full h-[140px] flex items-center justify-center bg-gray-50 rounded-t-2xl p-4"
                        >
                            <img
                                :src="brand.cover"
                                alt="brand"
                                loading="lazy"
                                class="w-16 sm:w-20 object-contain transition-transform group-hover:scale-110"
                            />
                        </figure>
                        <span
                            class="text-sm sm:text-lg font-semibold text-gray-700 text-center pb-4 block group-hover:text-primary transition-colors"
                        >
                            {{ brand.name }}
                        </span>
                    </router-link>
                </SwiperSlide>
            </Swiper>
        </div>
    </section>
</template>

<script>
import statusEnum from "../../../enums/modules/statusEnum";
import LoadingComponent from "../components/LoadingComponent";
import { Swiper, SwiperSlide } from "swiper/vue";
import { Autoplay, Navigation, Pagination } from "swiper/modules";
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";

export default {
    name: "ProductBrandComponent",
    components: {
        Swiper,
        SwiperSlide,
        LoadingComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            breakpoints: {
                0: { slidesPerView: "auto", spaceBetween: 16 },
                640: { slidesPerView: 4, spaceBetween: 24 },
                768: { slidesPerView: 5, spaceBetween: 24 },
                1024: { slidesPerView: 6, spaceBetween: 24 },
            },
        };
    },
    setup() {
        return {
            modules: [Navigation, Pagination, Autoplay],
        };
    },
    computed: {
        brands: function () {
            return this.$store.getters["frontendProductBrand/lists"];
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store
            .dispatch("frontendProductBrand/lists", {
                paginate: 0,
                order_column: "id",
                order_type: "asc",
                status: statusEnum.ACTIVE,
            })
            .then(() => {
                this.loading.isActive = false;
            })
            .catch(() => {
                this.loading.isActive = false;
            });
    },
};
</script>

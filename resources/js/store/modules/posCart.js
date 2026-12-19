import _ from "lodash";

export const posCart = {
    namespaced: true,
    state: {
        lists: [],
        subtotal: 0,
        total: 0,
        discount: 0,
        totalTax: 0,
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },
        subtotal: function (state) {
            return state.subtotal;
        },
        discount: function (state) {
            return state.discount;
        },
        total: function (state) {
            return state.total;
        },
        totalTax: function (state) {
            return state.totalTax;
        },
    },
    actions: {
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                if (Object.keys(payload).length > 0) {
                    let isNew = false;
                    let productMatch = false;
                    if (context.state.lists.length === 0) {
                        isNew = true;
                    } else {
                        _.forEach(context.state.lists, (list, listKey) => {
                            if (
                                list.product_id === payload.product_id &&
                                list.variation_id === payload.variation_id
                            ) {
                                productMatch = true;
                                if (
                                    payload.quantity + list.quantity <=
                                    list.stock
                                ) {
                                    context.state.lists[listKey].quantity +=
                                        payload.quantity;
                                } else {
                                    reject({
                                        message: "stockOut",
                                        status: false,
                                    });
                                }
                            }
                        });

                        if (!productMatch) {
                            isNew = true;
                        }
                        productMatch = false;
                    }

                    if (isNew) {
                        context.state.lists.push({
                            name: payload.name,
                            product_id: payload.product_id,
                            image: payload.image,
                            variation_names: payload.variation_names,
                            variation_id: payload.variation_id,
                            sku: payload.sku,
                            stock: payload.stock,
                            taxes: payload.taxes,
                            shipping: payload.shipping,
                            quantity: payload.quantity,
                            discount: payload.discount,
                            price: payload.price,
                            old_price: payload.old_price,
                            total_tax: 0,
                            subtotal: 0,
                            total: 0,
                            total_price: payload.total_price,
                        });
                        isNew = false;
                    }
                }
                context.commit("taxCalculation");
                context.commit("subtotal");
                resolve({ data: context.state.lists, status: true });
            });
        },
        quantity: function (context, payload) {
            context.commit("quantity", payload);
            context.commit("taxCalculation");
            context.commit("subtotal");
        },
        remove: function (context, payload) {
            context.commit("remove", payload);

            // 🔥 Discount validation
            let cartTotal = _.sumBy(
                context.state.lists,
                (l) => l.price * l.quantity,
            );

            if (context.state.discount > cartTotal) {
                context.commit("discount", cartTotal);
            }

            context.commit("taxCalculation");
            context.commit("subtotal");
        },

        resetCart: function (context) {
            context.commit("resetCart");
        },
        discount: function (context, payload) {
            context.commit("discount", payload);
            context.commit("taxCalculation"); // 🔥 Missing step
            context.commit("subtotal");
        },
    },
    mutations: {
        subtotal: function (state) {
            let subtotal = 0;

            _.forEach(state.lists, (list, index) => {
                let taxRate = list.price >= 2500 ? 18 : 5;

                state.lists[index].subtotal = Number(
                    (
                        (list.price * list.quantity) /
                        (1 + taxRate / 100)
                    ).toFixed(2),
                );

                subtotal += state.lists[index].subtotal;
            });

            state.subtotal = Number(subtotal.toFixed(2));

            state.total = state.subtotal - state.discount + state.totalTax;
        },

        quantity: function (state, payload) {
            if (payload.status === "increment") {
                state.lists[payload.id].quantity++;
            } else if (payload.status === "decrement") {
                if (state.lists[payload.id].quantity !== 1) {
                    state.lists[payload.id].quantity--;
                }
            } else {
                state.lists[payload.id].quantity = payload.status;
            }

            state.lists[payload.id].total_price =
                state.lists[payload.id].price *
                state.lists[payload.id].quantity;
        },
        remove: function (state, payload) {
            state.lists.splice(payload.id, 1);
        },
        discount: function (state, payload) {
            state.discount = Number(payload);
        },
        taxCalculation: function (state) {
            let stateTotalTax = 0;

            let cartTotal = _.sumBy(state.lists, (l) => l.price * l.quantity);

            _.forEach(state.lists, (list, index) => {
                let itemTotal = Number((list.price * list.quantity).toFixed(2));

                // GST slab
                let taxRate = list.price >= 2500 ? 18 : 5;

                /* ---------- Step 1 : Tax excluded base ---------- */
                let baseAmount = Number(
                    (itemTotal / (1 + taxRate / 100)).toFixed(2),
                );

                /* ---------- Step 2 : Discount distribution ---------- */
                let discountShare = 0;

                if (state.discount > 0 && cartTotal > 0) {
                    discountShare = Number(
                        ((itemTotal / cartTotal) * state.discount).toFixed(2),
                    );
                }

                /* ---------- Step 3 : Discounted taxable value ---------- */
                let discountedBase = Number(
                    (baseAmount - discountShare).toFixed(2),
                );

                if (discountedBase < 0) discountedBase = 0;

                /* ---------- Step 4 : GST after discount ---------- */
                let taxAmount = Number(
                    ((discountedBase * taxRate) / 100).toFixed(2),
                );

                state.lists[index].total_tax = taxAmount;
                stateTotalTax += taxAmount;
            });

            state.totalTax = Number(stateTotalTax.toFixed(2));
        },

        resetCart: function (state) {
            state.lists = [];
            state.subtotal = 0;
            state.total = 0;
            state.discount = 0;
            state.totalTax = 0;
        },
    },
};

import intlTelInput from "intl-tel-input";

import flags1x from "intl-tel-input/build/img/flags.webp?url";
import flags2x from "intl-tel-input/build/img/flags@2x.webp?url";

document.documentElement.style.setProperty(
    "--iti-path-flags-1x",
    `url(${flags1x})`,
);
document.documentElement.style.setProperty(
    "--iti-path-flags-2x",
    `url(${flags2x})`,
);

function initPhone(wrapper) {
    const input = wrapper.querySelector("[data-flux-phone-input]");
    if (!input || input._itiInit) return;
    input._itiInit = true;

    const config = wrapper.dataset.options ? JSON.parse(wrapper.dataset.options) : {};
    const initialCountry = wrapper.dataset.initialCountry || "us";
    const formatProp = wrapper.dataset.format || wrapper.dataset.value || "e164";
    const countryOrder = wrapper.dataset.countryOrder
        ? wrapper.dataset.countryOrder.split(",").filter(Boolean)
        : [];
    const onlyCountries = wrapper.dataset.onlyCountries
        ? wrapper.dataset.onlyCountries.split(",").filter(Boolean)
        : [];

    const [mode, formatHint] = formatProp.split(":");
    const explicitMode = mode === "object" || mode === "string";
    const isObject = mode === "object";
    const format = explicitMode ? formatHint || "e164" : mode || "e164";
    const singleCountry = onlyCountries.length === 1;
    const fallbackCountryCode = (
        singleCountry ? onlyCountries[0] : initialCountry
    )?.toLowerCase?.() || "";
    const customPlaceholder = input.getAttribute("placeholder");

    let wireModelAttr = null;
    for (const attr of [
        "wire:model.live",
        "wire:model.blur",
        "wire:model.lazy",
        "wire:model",
    ]) {
        if (input.hasAttribute(attr)) {
            wireModelAttr = input.getAttribute(attr);
            input.removeAttribute(attr);
            break;
        }
    }

    const itiOptions = {
        initialCountry:
            config.geoIpLookup && initialCountry === "auto"
                ? "auto"
                : singleCountry
                  ? onlyCountries[0]
                  : initialCountry,
        ...(countryOrder.length && { countryOrder }),
        ...(onlyCountries.length && { onlyCountries }),
        showFlags: singleCountry ? false : config.showFlags !== false,
        allowDropdown: singleCountry ? false : config.allowDropdown !== false,
        countrySearch: config.countrySearch !== false,
        fixDropdownWidth: config.fixDropdownWidth !== false,
        formatAsYouType: config.formatAsYouType !== false,
        formatOnDisplay: config.formatOnDisplay !== false,
        nationalMode: Boolean(config.nationalMode),
        separateDialCode: Boolean(config.separateDialCode),
        strictMode: config.strictMode !== false,
        allowPhonewords: Boolean(config.allowPhonewords),
        allowNumberExtensions: Boolean(config.allowNumberExtensions),
        useFullscreenPopup: config.useFullscreenPopup !== false,
        autoPlaceholder: config.autoPlaceholder || "polite",
        dropdownContainer: document.body,
        loadUtils: () => import("intl-tel-input/utils"),
    };

    if (config.geoIpLookup && typeof fetch === "function") {
        itiOptions.geoIpLookup = function (success, failure) {
            const endpoint = config.geoIpLookup.endpoint;
            if (!endpoint) {
                failure();
                return;
            }

            fetch(endpoint, {
                headers: config.geoIpLookup.headers || {},
            })
                .then((response) => response.json())
                .then((data) => {
                    const iso2 = data?.[config.geoIpLookup.countryKey || "country_code"];
                    if (typeof iso2 === "string" && iso2.length === 2) {
                        success(iso2.toLowerCase());
                        return;
                    }

                    failure();
                })
                .catch(() => failure());
        };
    }

    const iti = intlTelInput(input, itiOptions);

    wrapper.setAttribute("data-iti-ready", "");
    if (singleCountry) wrapper.setAttribute("data-single-country", "");
    if (config.rtl) wrapper.setAttribute("dir", "rtl");

    iti.promise.then(() => {
        let currentCoreLength = null;

        function getDigits(value = input.value) {
            return value.replace(/\D/g, "");
        }

        function getCurrentCountry() {
            return iti.getSelectedCountryData() || {};
        }

        function getCountryDataByIso2(iso2) {
            if (!iso2) return null;

            return (
                intlTelInput
                    .getCountryData?.()
                    .find((country) => country.iso2 === iso2.toLowerCase()) || null
            );
        }

        function getCountryDataByDialCode(dialCode) {
            const digits = (dialCode || "").replace(/\D/g, "");
            if (!digits) return null;

            return intlTelInput.getCountryData?.().find((country) => country.dialCode === digits) || null;
        }

        function resolveCountry() {
            const currentCountry = getCurrentCountry();
            if (currentCountry?.iso2) {
                return currentCountry;
            }

            return getCountryDataByIso2(fallbackCountryCode) || {};
        }

        function ensureCountrySelected() {
            const currentCountry = getCurrentCountry();

            if (!currentCountry?.iso2 && fallbackCountryCode) {
                iti.setCountry(fallbackCountryCode);
            }
        }

        function parseIncomingValue(value) {
            const raw = (value || "").trim();
            if (!raw) return null;

            try {
                const parsed = JSON.parse(raw);
                if (!parsed || typeof parsed !== "object") return null;

                const countryCode =
                    typeof parsed.country_code === "string" && parsed.country_code.length === 2
                        ? parsed.country_code.toLowerCase()
                        : typeof parsed.country === "string" && parsed.country.length === 2
                          ? parsed.country.toLowerCase()
                          : null;
                const dialCountry =
                    !countryCode && typeof parsed.dial_code === "string"
                        ? getCountryDataByDialCode(parsed.dial_code)?.iso2 || null
                        : null;
                const phoneNumber =
                    typeof parsed.phone_number === "string"
                        ? parsed.phone_number.replace(/\D/g, "")
                        : "";
                const number = typeof parsed.number === "string" ? parsed.number.trim() : "";
                const preferredCountryCode = singleCountry
                    ? fallbackCountryCode
                    : countryCode || dialCountry;

                return {
                    countryCode: preferredCountryCode,
                    rawValue:
                        number ||
                        (typeof parsed.dial_code === "string" && phoneNumber
                            ? `${parsed.dial_code}${phoneNumber}`
                            : phoneNumber),
                };
            } catch (_) {
                return {
                    countryCode: null,
                    rawValue: raw,
                };
            }
        }

        function getNationalPrefixDigits() {
            const country = resolveCountry();
            return (country.nationalPrefix || "").replace(/\D/g, "");
        }

        function splitNumberParts(value = input.value) {
            const raw = value.trim();
            const digits = getDigits(raw);
            const country = resolveCountry();
            const dialCode = country.dialCode || "";
            const nationalPrefix = getNationalPrefixDigits();

            if (raw.startsWith("+") && dialCode && digits.startsWith(dialCode)) {
                return {
                    prefix: `+${dialCode}`,
                    localDigits: digits.slice(dialCode.length),
                };
            }

            if (
                nationalPrefix &&
                digits.startsWith(nationalPrefix) &&
                digits.length > nationalPrefix.length
            ) {
                return {
                    prefix: nationalPrefix,
                    localDigits: digits.slice(nationalPrefix.length),
                };
            }

            return {
                prefix: "",
                localDigits: digits,
            };
        }

        function getLocalDigits(value = input.value) {
            return splitNumberParts(value).localDigits;
        }

        function hasCompleteLocalNumber(value = input.value) {
            if (!currentCoreLength) return false;
            return getLocalDigits(value).length >= currentCoreLength;
        }

        function clampRawValue(value = input.value) {
            if (!currentCoreLength) return value.trim();

            const raw = value.trim();
            if (!raw) return "";

            const { prefix, localDigits } = splitNumberParts(raw);

            return `${prefix}${localDigits.slice(0, currentCoreLength)}`;
        }

        function getFullNumber() {
            const raw = clampRawValue();
            if (!raw) return "";

            const country = resolveCountry();
            const digits = getDigits(raw);
            const e164 = iti.getNumber(intlTelInput.utils.numberFormat.E164);

            if (e164) return e164;
            if (raw.startsWith("+")) return `+${digits}`;
            if (country.dialCode && digits) return `+${country.dialCode}${digits}`;

            return raw;
        }

        function getPhoneNumberDigits(value = input.value) {
            const fullNumber = getFullNumber();
            const country = resolveCountry();

            if (fullNumber && country.iso2) {
                return intlTelInput.utils.getCoreNumber(fullNumber, country.iso2) || "";
            }

            return getLocalDigits(value);
        }

        function getNationalNumberDigits() {
            const fullNumber = getFullNumber();
            const country = resolveCountry();

            if (!fullNumber || !country.iso2) {
                return getDigits(clampRawValue());
            }

            return (
                intlTelInput.utils
                    .formatNumber(
                        fullNumber,
                        country.iso2,
                        intlTelInput.utils.numberFormat.NATIONAL,
                    )
                    .replace(/\D/g, "") || getDigits(clampRawValue())
            );
        }

        function getNormalizedStringValue() {
            const raw = clampRawValue();
            if (!raw) return "";

            switch (format) {
                case "significant":
                    return getPhoneNumberDigits(raw);
                case "national":
                    return getNationalNumberDigits();
                case "e164":
                default:
                    return getFullNumber();
            }
        }

        function formatSignificantNumber() {
            const raw = input.value.trim();
            if (!raw) return "";

            const country = resolveCountry();
            const iso2 = country.iso2;
            const fullNumber = getFullNumber();
            const digits = getDigits(raw);
            const nationalPrefix = country.nationalPrefix || "";

            if (!iso2) return raw;

            if (!raw.startsWith("+") && nationalPrefix && digits.startsWith(nationalPrefix)) {
                return intlTelInput.utils.formatNumberAsYouType(digits, iso2);
            }

            const coreNumber = fullNumber
                ? intlTelInput.utils.getCoreNumber(fullNumber, iso2)
                : "";

            return intlTelInput.utils.formatNumberAsYouType(coreNumber || digits, iso2);
        }

        function formatIncompleteValue() {
            const raw = input.value.trim();
            if (!raw) return "";

            const country = resolveCountry();
            const iso2 = country.iso2;

            if (!iso2) return raw;

            return intlTelInput.utils.formatNumberAsYouType(raw, iso2) || raw;
        }

        function formatVisibleValue() {
            const raw = clampRawValue();
            if (!raw) return "";

            const country = getCurrentCountry();
            const iso2 = country.iso2;
            const fullNumber = getFullNumber();

            if (!iso2 || !fullNumber) return raw;
            if (!raw.startsWith("+") && !hasCompleteLocalNumber(raw)) {
                return formatIncompleteValue();
            }

            switch (format) {
                case "e164":
                    return (
                        intlTelInput.utils.formatNumber(
                            fullNumber,
                            iso2,
                            intlTelInput.utils.numberFormat.INTERNATIONAL,
                        ) || raw
                    );
                case "national":
                    return (
                        intlTelInput.utils.formatNumber(
                            fullNumber,
                            iso2,
                            intlTelInput.utils.numberFormat.NATIONAL,
                        ) || raw
                    );
                case "significant":
                    return formatSignificantNumber() || raw;
                default:
                    return raw;
            }
        }

        function applyCountryMeta(iso) {
            try {
                const example = intlTelInput.utils.getExampleNumber(
                    iso,
                    true,
                    intlTelInput.utils.numberType.MOBILE,
                );
                const e164Example = intlTelInput.utils.getExampleNumber(
                    iso,
                    false,
                    intlTelInput.utils.numberType.MOBILE,
                    true,
                );

                currentCoreLength = e164Example
                    ? intlTelInput.utils.getCoreNumber(e164Example, iso).length
                    : null;

                if (!customPlaceholder) {
                    const coreNumber = e164Example
                        ? intlTelInput.utils.getCoreNumber(e164Example, iso)
                        : "";

                    const nextPlaceholder = (() => {
                        switch (format) {
                            case "e164":
                                return (
                                    intlTelInput.utils.formatNumber(
                                        e164Example,
                                        iso,
                                        intlTelInput.utils.numberFormat.INTERNATIONAL,
                                    ) ||
                                    example ||
                                    e164Example ||
                                    ""
                                );
                            case "significant":
                                return (
                                    intlTelInput.utils.formatNumberAsYouType(
                                        coreNumber,
                                        iso,
                                    ) ||
                                    coreNumber ||
                                    example ||
                                    ""
                                );
                            case "national":
                            default:
                                return example || "";
                        }
                    })();

                    if (nextPlaceholder) {
                        input.placeholder = nextPlaceholder;
                    }
                }
            } catch (_) {}
        }

        function buildValue() {
            const raw = clampRawValue();
            if (!raw) return "";

            const country = resolveCountry();
            const number = getNormalizedStringValue();

            if (!isObject) return number;

            return JSON.stringify({
                number,
                phone_number: getPhoneNumberDigits(raw),
                dial_code: country?.dialCode ? `+${country.dialCode}` : "",
                country_code: (country?.iso2 || "").toUpperCase(),
            });
        }

        let formInput = wrapper.querySelector("[data-livewire-phone-hidden]");
        if (!formInput) {
            formInput = document.createElement("input");
            formInput.type = "hidden";
            formInput.setAttribute("data-livewire-phone-hidden", "");
            wrapper.appendChild(formInput);
        }

        formInput.name = input.name || wireModelAttr || formInput.name || "";
        formInput.autocomplete = "off";
        formInput.tabIndex = -1;
        formInput.setAttribute("aria-hidden", "true");
        formInput.setAttribute("data-lpignore", "true");
        input.removeAttribute("name");

        function getRestoredValue() {
            const visibleValue = input.value?.trim() || "";
            const hiddenValue = formInput.value?.trim() || "";

            if (!hiddenValue) return visibleValue;
            if (!visibleValue) return hiddenValue;

            const hiddenParsed = parseIncomingValue(hiddenValue);
            const visibleParsed = parseIncomingValue(visibleValue);
            const hiddenRaw = hiddenParsed?.rawValue?.trim() || "";
            const visibleRaw = visibleParsed?.rawValue?.trim() || "";

            if (hiddenRaw && !visibleRaw) return hiddenValue;
            if (visibleRaw && !hiddenRaw) return visibleValue;

            return hiddenValue.length >= visibleValue.length ? hiddenValue : visibleValue;
        }

        function syncVisibleInput() {
            const clampedRaw = clampRawValue();
            if (clampedRaw && input.value !== clampedRaw) {
                input.value = clampedRaw;
            }

            const formatted = formatVisibleValue();
            if (!formatted || input.value === formatted) return;

            input.value = formatted;
            requestAnimationFrame(() => {
                const end = input.value.length;
                input.setSelectionRange(end, end);
            });
        }

        function syncToLivewire(formatted) {
            if (!wireModelAttr) return;

            const wireId = wrapper.closest("[wire\\:id]")?.getAttribute("wire:id");
            const component = wireId ? window.Livewire?.find(wireId) : null;

            if (component) {
                component.$wire.set(wireModelAttr, formatted, false);
            }
        }

        function syncLocalState() {
            ensureCountrySelected();
            syncVisibleInput();
            const formatted = buildValue();
            formInput.value = formatted;

            return formatted;
        }

        function commitValue() {
            const formatted = syncLocalState();
            syncToLivewire(formatted);

            wrapper.dispatchEvent(
                new CustomEvent("livewire-phone:change", {
                    bubbles: true,
                    detail: {
                        value: formatted,
                    },
                }),
            );
        }

        const restoredValue = getRestoredValue();
        const incomingValue = parseIncomingValue(restoredValue);
        if (incomingValue?.countryCode) {
            iti.setCountry(incomingValue.countryCode);
        }
        ensureCountrySelected();
        if (incomingValue?.rawValue) {
            input.value = incomingValue.rawValue;
        }

        applyCountryMeta(resolveCountry().iso2 || incomingValue?.countryCode || fallbackCountryCode || initialCountry);

        input.addEventListener("input", syncLocalState);
        input.addEventListener("change", commitValue);
        input.addEventListener("blur", commitValue);
        input.addEventListener("countrychange", () => {
            applyCountryMeta(resolveCountry().iso2);
            commitValue();
        });

        if (input.value) commitValue();

        let lastObservedValue = input.value;
        let lastObservedFormValue = formInput.value;
        let autofillWatchRuns = 0;
        const autofillWatchLimit = 20;
        const autofillWatch = window.setInterval(() => {
            autofillWatchRuns += 1;

            if (
                input.value !== lastObservedValue ||
                formInput.value !== lastObservedFormValue
            ) {
                lastObservedValue = input.value;
                lastObservedFormValue = formInput.value;

                const restoredInputValue = getRestoredValue();
                if (restoredInputValue && restoredInputValue !== input.value) {
                    const restoredIncomingValue = parseIncomingValue(restoredInputValue);
                    if (restoredIncomingValue?.countryCode) {
                        iti.setCountry(restoredIncomingValue.countryCode);
                    }
                    if (restoredIncomingValue?.rawValue) {
                        input.value = restoredIncomingValue.rawValue;
                    }
                }

                commitValue();
            }

            if (autofillWatchRuns >= autofillWatchLimit) {
                window.clearInterval(autofillWatch);
            }
        }, 250);

        wrapper._livewirePhoneSync = () => {
            const restoredInputValue = getRestoredValue();
            const restoredIncomingValue = parseIncomingValue(restoredInputValue);

            if (restoredIncomingValue?.countryCode) {
                iti.setCountry(restoredIncomingValue.countryCode);
            }

            ensureCountrySelected();

            if (restoredIncomingValue?.rawValue) {
                input.value = restoredIncomingValue.rawValue;
            }

            commitValue();
        };
    });

    input.addEventListener("open:countrydropdown", () => {
        const search = document.querySelector(".iti__search-input");
        if (search) setTimeout(() => search.focus(), 30);
    });
}

function initAll() {
    document.querySelectorAll("[data-livewire-phone], [data-flux-phone]").forEach(initPhone);
}

function syncAllPhones() {
    document.querySelectorAll("[data-livewire-phone], [data-flux-phone]").forEach((wrapper) => {
        wrapper._livewirePhoneSync?.();
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
} else {
    initAll();
}

document.addEventListener("livewire:navigated", initAll);
document.addEventListener("livewire:updated", initAll);
window.addEventListener("pageshow", () => {
    initAll();
    syncAllPhones();
});

import intlTelInput from "intl-tel-input";
import "intl-tel-input/styles";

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
    const valueProp = wrapper.dataset.value || "e164";
    const countryOrder = wrapper.dataset.countryOrder
        ? wrapper.dataset.countryOrder.split(",").filter(Boolean)
        : [];
    const onlyCountries = wrapper.dataset.onlyCountries
        ? wrapper.dataset.onlyCountries.split(",").filter(Boolean)
        : [];

    const [mode, formatHint] = valueProp.split(":");
    const isObject = mode === "object";
    const format = formatHint || (isObject ? "e164" : mode);
    const singleCountry = onlyCountries.length === 1;
    const hiddenInputConfig = config.hiddenInputs || {};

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

        function getNationalPrefixDigits() {
            const country = getCurrentCountry();
            return (country.nationalPrefix || "").replace(/\D/g, "");
        }

        function splitNumberParts(value = input.value) {
            const raw = value.trim();
            const digits = getDigits(raw);
            const country = getCurrentCountry();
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

            const country = getCurrentCountry();
            const digits = getDigits(raw);
            const e164 = iti.getNumber(intlTelInput.utils.numberFormat.E164);

            if (e164) return e164;
            if (raw.startsWith("+")) return `+${digits}`;
            if (country.dialCode && digits) return `+${country.dialCode}${digits}`;

            return raw;
        }

        function formatSignificantNumber() {
            const raw = input.value.trim();
            if (!raw) return "";

            const country = getCurrentCountry();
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

            const country = getCurrentCountry();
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
                const e164Example = intlTelInput.utils.getExampleNumber(
                    iso,
                    false,
                    intlTelInput.utils.numberType.MOBILE,
                    true,
                );

                currentCoreLength = e164Example
                    ? intlTelInput.utils.getCoreNumber(e164Example, iso).length
                    : null;
            } catch (_) {}
        }

        function buildValue() {
            const raw = clampRawValue();
            if (!raw) return "";

            const country = getCurrentCountry();
            const number = formatVisibleValue() || raw;

            if (!isObject) return number;

            return JSON.stringify({
                number,
                dial_code: country?.dialCode ? `+${country.dialCode}` : "",
                country: country?.iso2 ?? "",
                valid: iti.isValidNumber(),
                error: iti.getValidationError(),
                type: iti.getNumberType(),
            });
        }

        const formInput = document.createElement("input");
        formInput.type = "hidden";
        formInput.name = input.name || wireModelAttr || "";
        input.removeAttribute("name");
        wrapper.appendChild(formInput);

        function buildHiddenInput(suffix) {
            const hiddenInput = document.createElement("input");
            hiddenInput.type = "hidden";
            hiddenInput.name = `${formInput.name}_${suffix}`;
            wrapper.appendChild(hiddenInput);

            return hiddenInput;
        }

        const hiddenInputs = {
            country:
                hiddenInputConfig.country && formInput.name
                    ? buildHiddenInput("country")
                    : null,
            error:
                hiddenInputConfig.error && formInput.name
                    ? buildHiddenInput("error")
                    : null,
            valid:
                hiddenInputConfig.valid && formInput.name
                    ? buildHiddenInput("valid")
                    : null,
            type:
                hiddenInputConfig.type && formInput.name
                    ? buildHiddenInput("type")
                    : null,
        };

        function setMetadataInputs() {
            const country = getCurrentCountry();
            const valid = iti.isValidNumber();
            const error = iti.getValidationError();
            const type = iti.getNumberType();

            if (hiddenInputs.country) {
                hiddenInputs.country.value = country?.iso2 ?? "";
            }

            if (hiddenInputs.valid) {
                hiddenInputs.valid.value = valid === null ? "" : String(valid);
            }

            if (hiddenInputs.error) {
                hiddenInputs.error.value = error ?? "";
            }

            if (hiddenInputs.type) {
                hiddenInputs.type.value = type ?? "";
            }

            wrapper.dataset.phoneValid = valid === null ? "" : String(valid);
            wrapper.dataset.phoneError = error ?? "";
            wrapper.dataset.phoneType = type ?? "";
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

        function syncToLivewire() {
            if (!wireModelAttr) return;

            const formatted = buildValue();
            const wireId = wrapper.closest("[wire\\:id]")?.getAttribute("wire:id");
            const component = wireId ? window.Livewire?.find(wireId) : null;

            if (component) {
                component.$wire.set(wireModelAttr, formatted, false);
            }
        }

        function syncAll() {
            syncVisibleInput();
            const formatted = buildValue();
            formInput.value = formatted;
            setMetadataInputs();
            syncToLivewire();

            wrapper.dispatchEvent(
                new CustomEvent("livewire-phone:change", {
                    bubbles: true,
                    detail: {
                        value: formatted,
                        country: hiddenInputs.country?.value || "",
                        valid: hiddenInputs.valid?.value || "",
                        error: hiddenInputs.error?.value || "",
                        type: hiddenInputs.type?.value || "",
                    },
                }),
            );
        }

        applyCountryMeta(iti.getSelectedCountryData()?.iso2 || initialCountry);

        input.addEventListener("input", syncAll);
        input.addEventListener("blur", syncAll);
        input.addEventListener("countrychange", () => {
            applyCountryMeta(iti.getSelectedCountryData()?.iso2);
            syncAll();
        });

        if (input.value) syncAll();
    });

    input.addEventListener("open:countrydropdown", () => {
        const search = document.querySelector(".iti__search-input");
        if (search) setTimeout(() => search.focus(), 30);
    });
}

function initAll() {
    document.querySelectorAll("[data-livewire-phone], [data-flux-phone]").forEach(initPhone);
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
} else {
    initAll();
}

document.addEventListener("livewire:navigated", initAll);
document.addEventListener("livewire:updated", initAll);

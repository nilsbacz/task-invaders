export default {
    rules: {
        'declaration-block-no-duplicate-properties': true,
        'no-invalid-position-declaration': true,
        'property-no-unknown': true,
        'selector-no-invalid': true,
        'max-nesting-depth': 1,
        'selector-nested-pattern': ['(^|\\s)&(?![\\w-])', {
            splitList: true,
            message: 'Use & to anchor nested selectors to their parent rule.',
        }],
        'selector-disallowed-list': [['/^(?!.*&)\\.[\\w-]+(?:[:.\\[#]|\\s|[>+~])/'], {
            splitList: true,
            message: 'Nest class-based states, pseudo-elements, and contextual selectors with &.',
        }],
    },
};

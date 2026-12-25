// Stimulus only. The stylesheets are linked by the shell with asset(): importing CSS from
// JavaScript puts "data:" entries in the import map, which the Content Security Policy of
// rule 11 forbids, and the policy is worth more than the convenience.
import './stimulus_bootstrap.js';
